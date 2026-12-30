<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\User;
use App\Entity\Client;
use App\Entity\SiteActivity;
use App\Entity\ProjectStage;
use App\Entity\ProjectDocument;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\String\UnicodeString;
use App\Repository\ClientRepository;
use App\Repository\ProjectRepository;
use App\Repository\SiteActivityRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\ImageUploader;

class GestionProjetController extends AbstractController
{
    #[Route('/', name: 'app_dashboard')]
    public function dashboard(ProjectRepository $projects, SiteActivityRepository $activities, UserRepository $users): Response
    {
        if ($this->isGranted('ROLE_CLIENT')) {
            return $this->redirectToRoute('app_client_dashboard');
        }

        $allProjectData = array_map(fn(Project $project): array => $this->projectData($project, $users), $projects->findAllWithClient());
        $projectData = $allProjectData;
        if ($this->isGranted('ROLE_DEVELOPER') && !$this->isGranted('ROLE_ADMIN')) {
            $user = $this->getUser();
            $projectData = array_values(array_filter($projectData, static fn(array $project): bool => $user instanceof User && in_array($user->getId(), $project['developerIds'], true)));
        }
        $developerAccounts = array_values(array_filter($users->findAll(), static fn(User $user): bool => $user->isDeveloperRole()));
        usort($developerAccounts, static fn(User $left, User $right): int => strcasecmp($left->getFullName(), $right->getFullName()));
        $developerAssignments = array_map(static fn(User $developer): array => [
            'user' => $developer,
            'projects' => array_values(array_filter($allProjectData, static fn(array $project): bool => in_array($developer->getId(), $project['developerIds'], true))),
        ], $developerAccounts);
        $totalProgress = array_sum(array_column($projectData, 'avancement'));
        $ongoingProjects = array_values(array_filter($projectData, static fn (array $project): bool => !in_array($project['statutCode'], ['done', 'abandoned'], true)));
        usort($ongoingProjects, static fn (array $left, array $right): int => strcmp($left['deadlineValue'], $right['deadlineValue']));
        $upcomingDeadlines = array_values(array_filter($ongoingProjects, static fn (array $project): bool => $project['deadlineValue'] >= (new \DateTimeImmutable('today'))->format('Y-m-d')));
        $upcomingDeadlines = array_slice($upcomingDeadlines, 0, 5);

        $today = new \DateTimeImmutable('today');
        $monthStart = $today->modify('first day of this month');
        $monthNames = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $deadlineDates = array_column($ongoingProjects, 'deadlineValue');
        $calendarDays = array_fill(0, (int) $monthStart->format('N') - 1, null);
        for ($dayNumber = 1; $dayNumber <= (int) $monthStart->format('t'); ++$dayNumber) {
            $date = $monthStart->modify('+'.($dayNumber - 1).' days');
            $dateValue = $date->format('Y-m-d');
            $calendarDays[] = ['number' => $dayNumber, 'today' => $dateValue === $today->format('Y-m-d'), 'hasDeadline' => in_array($dateValue, $deadlineDates, true)];
        }
        while (count($calendarDays) % 7 !== 0) $calendarDays[] = null;

        return $this->render('dashboard.html.twig', [
            'projets' => $projectData,
            'developerAssignments' => $developerAssignments,
            'ongoingProjects' => array_slice($ongoingProjects, 0, 4),
            'upcomingDeadlines' => $upcomingDeadlines,
            'calendarDays' => $calendarDays,
            'calendarLabel' => ucfirst($monthNames[(int) $today->format('n')]).' '.$today->format('Y'),
            'activeCount' => \count(array_filter($projectData, static fn(array $project): bool => !in_array($project['statutCode'], ['done', 'abandoned'], true))),
            'reviewCount' => \count(array_filter($projectData, static fn(array $project): bool => in_array($project['statutCode'], ['review', 'beta'], true))),
            'doneCount' => \count(array_filter($projectData, static fn(array $project): bool => $project['statutCode'] === 'done')),
            'averageProgress' => $projectData === [] ? 0 : (int) round($totalProgress / \count($projectData)),
            'activities' => $activities->createProjectAndClientActivityQueryBuilder()->orderBy('activity.createdAt', 'DESC')->setMaxResults(8)->getQuery()->getResult(),
        ]);
    }

    #[Route('/developpeurs', name: 'app_developpeurs')]
    public function developpeurs(ProjectRepository $projects, UserRepository $users): Response
    {
        if ($this->isGranted('ROLE_CLIENT')) {
            throw $this->createAccessDeniedException();
        }

        $projectData = array_map(fn(Project $project): array => $this->projectData($project, $users), $projects->findAllWithClient());
        $developers = array_values(array_filter($users->findAll(), static fn(User $user): bool => $user->isDeveloperRole()));
        usort($developers, static fn(User $left, User $right): int => strcasecmp($left->getFullName(), $right->getFullName()));
        $assignments = array_map(static function (User $developer) use ($projectData): array {
            $assignedProjects = array_values(array_filter($projectData, static fn(array $project): bool => in_array($developer->getId(), $project['developerIds'], true)));
            $activeCount = count(array_filter($assignedProjects, static fn(array $project): bool => in_array($project['statutCode'], ['progress', 'beta'], true)));

            return ['user' => $developer, 'projects' => $assignedProjects, 'activeCount' => $activeCount];
        }, $developers);

        return $this->render('developpeurs.html.twig', ['developerAssignments' => $assignments]);
    }

    #[Route('/espace-client', name: 'app_client_dashboard')]
    public function espaceClient(ProjectRepository $projects, UserRepository $users): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        if ($user->getClient() === null)
            return $this->render('client/unassigned.html.twig');

        return $this->render('client/dashboard.html.twig', [
            'projets' => array_map(fn(Project $project): array => $this->projectData($project, $users), $projects->findForClient($user->getClient())),
            'client_name' => $user->getClient()->getName(),
        ]);
    }

    #[Route('/projets', name: 'app_projets')]
    public function liste(ProjectRepository $projects, ClientRepository $clients, UserRepository $users, Request $request, EntityManagerInterface $em, CsrfTokenManagerInterface $csrf, ImageUploader $images): Response
    {
        if (!$this->isGranted('ROLE_ASSISTANT') && !$this->isGranted('ROLE_DEVELOPER'))
            throw $this->createAccessDeniedException();
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        if ($request->isMethod('POST') && !$isAdmin)
            throw $this->createAccessDeniedException();
        $errors = [];
        $form = ['name' => '', 'company' => '', 'deadline' => '', 'preview_url' => '', 'back_preview_url' => '', 'developers' => []];
        if ($request->isMethod('POST')) {
            foreach ($form as $key => $_) {
                $form[$key] = $key === 'developers' ? $request->request->all('developers') : $request->request->getString($key);
            }
            if ($form['company'] === '__new__')
                $form['company'] = trim($request->request->getString('new_company'));
            $deadline = \DateTimeImmutable::createFromFormat('!Y-m-d', $form['deadline']);
            if (!$csrf->isTokenValid(new CsrfToken('create_project', $request->request->getString('_token'))))
                $errors[] = 'Votre session a expiré. Rechargez la page.';
            if (trim($form['name']) === '' || mb_strlen($form['name']) > 180)
                $errors[] = 'Saisissez un nom de projet valide.';
            if (trim($form['company']) === '' || mb_strlen($form['company']) > 180)
                $errors[] = 'Saisissez le nom de l’entreprise.';
            if (!$deadline || $deadline->format('Y-m-d') !== $form['deadline'])
                $errors[] = 'Choisissez une date de livraison valide.';
            foreach ([$form['preview_url'], $form['back_preview_url']] as $previewUrl)
                if ($previewUrl !== '' && (!filter_var($previewUrl, FILTER_VALIDATE_URL) || !in_array(parse_url($previewUrl, PHP_URL_SCHEME), ['http', 'https'], true)))
                    $errors[] = 'Saisissez des liens de prévisualisation http(s) valides.';
            $client = $clients->findOneBy(['name' => trim($form['company'])]);
            $developers = [];
            foreach ($form['developers'] as $developerId) {
                $developer = $users->find((int) $developerId);
                if (!$developer || !$developer->isDeveloperRole()) {
                    $errors[] = 'Sélectionnez uniquement des comptes développeur valides.';
                    continue;
                }
                $developers[] = $developer;
            }
            if ($errors === []) {
                $companyCreated = $client === null;
                $client ??= new Client(trim($form['company']));
                $em->persist($client);
                $name = trim($form['name']);
                $words = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $initials = implode('', array_map(static fn(string $word): string => (new UnicodeString($word))->slice(0, 1)->upper()->toString(), array_slice($words, 0, 2)));
                $team = array_map(static fn(User $user): string => implode('', array_map(static fn(string $word): string => (new UnicodeString($word))->slice(0, 1)->upper()->toString(), array_slice(preg_split('/\s+/', $user->getFullName(), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 2))), $developers);
                $project = new Project($client, $name, 'pending', 0, $deadline, 'violet', $initials, $team);
                $project->setPreviewUrl($form['preview_url'] !== '' ? $form['preview_url'] : null);
                $project->setBackPreviewUrl($form['back_preview_url'] !== '' ? $form['back_preview_url'] : null);
                $project->setDeveloperIds(array_map(static fn(User $user): int => $user->getId(), $developers));
                try { $project->setImagePath($images->store($request->files->get('photo'), 'projects')); }
                catch (\Throwable $exception) { $errors[] = $exception->getMessage(); }
                if ($errors !== []) return $this->render('projet/liste.html.twig', ['projets' => array_map(fn(Project $item): array => $this->projectData($item, $users), $projects->findAllWithClient()), 'clients' => $clients->findBy([], ['name' => 'ASC']), 'developers' => array_values(array_filter($users->findAll(), static fn(User $user): bool => $user->isDeveloperRole())), 'form' => $form, 'errors' => $errors, 'canCreateProject' => $isAdmin], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
                $em->persist($project);
                if ($companyCreated)
                    $em->persist(new SiteActivity('Création du client « ' . $client->getName() . ' »', $this->getUser() instanceof User ? $this->getUser() : null));
                $em->persist(new SiteActivity('Création du projet « ' . $name . ' »', $this->getUser() instanceof User ? $this->getUser() : null, $project));
                $em->flush();
                $this->addFlash('success', 'Le projet a été créé.');
                return $this->redirectToRoute('app_projets');
            }
        }
        $projectList = $projects->findAllWithClient();
        if ($this->isGranted('ROLE_DEVELOPER') && !$isAdmin) {
            $projectList = array_values(array_filter($projectList, fn(Project $project): bool => in_array($this->getUser()?->getId(), $project->getDeveloperIds(), true)));
        }
        return $this->render('projet/liste.html.twig', [
            'projets' => array_map(fn(Project $project): array => $this->projectData($project, $users), $projectList),
            'clients' => $clients->findBy([], ['name' => 'ASC']),
            'developers' => array_values(array_filter($users->findAll(), static fn(User $user): bool => $user->isDeveloperRole())),
            'form' => $form,
            'errors' => $errors,
            'canCreateProject' => $isAdmin,
        ]);
    }

    #[Route('/projets/{id}', name: 'app_projet_detail', requirements: ['id' => '\d+'])]
    public function detail(int $id, ProjectRepository $projects, ClientRepository $clients, UserRepository $users, EntityManagerInterface $em): Response
    {
        $project = $projects->find($id);
        if ($project === null) {
            throw $this->createNotFoundException();
        }

        $user = $this->getUser();
        if (
            $this->isGranted('ROLE_CLIENT')
            && (!$user instanceof User || $user->getClient()?->getId() !== $project->getClient()->getId())
        ) {
            throw $this->createNotFoundException();
        }
        if ($this->isGranted('ROLE_DEVELOPER') && !$this->isGranted('ROLE_ADMIN') && (!$user instanceof User || !in_array($user->getId(), $project->getDeveloperIds(), true)))
            throw $this->createNotFoundException();

        return $this->render('projet/detail.html.twig', [
            'projet' => $this->projectData($project, $users),
            'etapes' => $em->getRepository(ProjectStage::class)->findBy(['project' => $project], ['position' => 'ASC', 'id' => 'ASC']),
            'documents' => $em->getRepository(ProjectDocument::class)->findBy(['project' => $project], ['createdAt' => 'DESC']),
            'developers' => array_values(array_filter($users->findAll(), static fn(User $candidate): bool => $candidate->isDeveloperRole())),
            'clients' => $clients->findBy([], ['name' => 'ASC']),
        ]);
    }

    private function projectData(Project $project, UserRepository $users): array
    {
        $statuses = [
            'in_progress' => ['En cours', 'progress'],
            'review' => ['Bêta', 'beta'],
            'beta' => ['Bêta', 'beta'],
            'pending' => ['En attente', 'pending'],
            'done' => ['Terminé', 'done'],
            'abandoned' => ['Abandonné', 'abandoned'],
        ];
        [$status, $statusCode] = $statuses[$project->getStatus()] ?? ['En attente', 'pending'];

        return [
            'id' => $project->getId(),
            'nom' => $project->getName(),
            'client' => $project->getClient()->getName(),
            'clientId' => $project->getClient()->getId(),
            'initiales' => $project->getInitials(),
            'couleur' => $project->getColor(),
            'statut' => $status,
            'statutCode' => $statusCode,
            'avancement' => $project->getProgress(),
            'echeance' => $project->getDeadline()->format('d/m/Y'),
            'deadlineValue' => $project->getDeadline()->format('Y-m-d'),
            'equipe' => $project->getDeveloperIds() === [] ? $project->getTeam() : array_values(array_filter(array_map(static function (int $id) use ($users): ?string {
                $user = $users->find($id);
                if (!$user)
                    return null;
                $words = preg_split('/\s+/', $user->getFullName(), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                return implode('', array_map(static fn(string $word): string => (new UnicodeString($word))->slice(0, 1)->upper()->toString(), array_slice($words, 0, 2)));
            }, $project->getDeveloperIds()))),
            'previewUrl' => $project->getPreviewUrl(),
            'frontPreviewUrl' => $project->getFrontPreviewUrl(),
            'backPreviewUrl' => $project->getBackPreviewUrl(),
            'createdAt' => $project->getCreatedAt(),
            'finishedAt' => $project->getFinishedAt(),
            'developerIds' => $project->getDeveloperIds(),
            'imagePath' => $project->getImagePath(),
            'clientImagePath' => $project->getClient()->getImagePath(),
        ];
    }
}
