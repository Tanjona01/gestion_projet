<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\Client;
use App\Entity\ProjectStage;
use App\Entity\SiteActivity;
use App\Entity\ProjectDocument;
use App\Entity\User;
use App\Repository\ProjectRepository;
use App\Repository\ClientRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\String\UnicodeString;
use App\Service\ImageUploader;

class ProjectWorkflowController extends AbstractController
{
    public function __construct(private readonly string $projectFilesDirectory)
    {
    }

    #[Route('/projets/{id}/modifier', name: 'app_projet_modifier', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function updateProject(int $id, Request $request, ProjectRepository $projects, ClientRepository $clients, UserRepository $users, EntityManagerInterface $em, CsrfTokenManagerInterface $csrf, ImageUploader $images): Response
    {
        $project = $projects->find($id) ?? throw $this->createNotFoundException();
        $this->assertCanUpdateProgress($project);
        if (!$csrf->isTokenValid(new CsrfToken('project_edit_'.$id, $request->request->getString('_token')))) {
            $this->addFlash('error', 'Le formulaire a expiré. Réessayez.');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }

        $status = $request->request->getString('status');
        $progress = filter_var($request->request->get('progress'), FILTER_VALIDATE_INT);
        $assistantOnly = $this->isGranted('ROLE_ASSISTANT') && !$this->isGranted('ROLE_DEVELOPER');
        $name = $assistantOnly ? $project->getName() : trim($request->request->getString('name'));
        $deadlineInput = $request->request->getString('deadline');
        $deadline = $assistantOnly ? $project->getDeadline() : \DateTimeImmutable::createFromFormat('!Y-m-d', $deadlineInput);
        if ($name === '' || (new UnicodeString($name))->length() > 180 || !$deadline || (!$assistantOnly && $deadline->format('Y-m-d') !== $deadlineInput) || !in_array($status, ['pending', 'in_progress', 'beta', 'review', 'done', 'abandoned'], true) || $progress === false || $progress < 0 || $progress > 100) {
            $this->addFlash('error', 'Vérifiez la date, le statut et le pourcentage d’avancement.');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }

        $project->setDeadline($deadline);
        $project->setName($name);
        $nameWords = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $project->setInitials(implode('', array_map(static fn (string $word): string => (new UnicodeString($word))->slice(0, 1)->upper()->toString(), array_slice($nameWords, 0, 2))));
        $project->setStatus($status);
        $project->setProgress($progress);
        if (!$assistantOnly) {
            try {
                $imagePath = $images->store($request->files->get('photo'), 'projects');
                if ($imagePath !== null) $project->setImagePath($imagePath);
            } catch (\Throwable $exception) {
                $this->addFlash('error', $exception->getMessage());
                return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
            }
            $front = trim($request->request->getString('front_preview_url'));
            $back = trim($request->request->getString('back_preview_url'));
            foreach ([$front, $back] as $url) {
                if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true))) {
                    $this->addFlash('error', 'Les liens de prévisualisation doivent utiliser une adresse http(s) valide.');
                    return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
                }
            }
            $project->setFrontPreviewUrl($front !== '' ? $front : null);
            $project->setBackPreviewUrl($back !== '' ? $back : null);
            if ($this->isGranted('ROLE_ADMIN')) {
                $client = $clients->find((int) $request->request->get('client_id'));
                if (!$client instanceof Client) {
                    $this->addFlash('error', 'Sélectionnez une entreprise cliente valide.');
                    return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
                }
                $project->setClient($client);
                $developerIds = [];
                foreach ($request->request->all('developer_ids') as $developerId) {
                    $developer = $users->find((int) $developerId);
                    if (!$developer || !$developer->isDeveloperRole()) {
                        $this->addFlash('error', 'Seuls les comptes développeur peuvent être affectés.');
                        return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
                    }
                    $developerIds[] = $developer->getId();
                }
                $project->setDeveloperIds($developerIds);
            }
        }
        $em->persist(new SiteActivity('Mise à jour du projet « '.$project->getName().' »', $this->getUser() instanceof User ? $this->getUser() : null, $project));
        $em->flush();
        $this->addFlash('success', 'Les dates et le statut du projet ont été mis à jour.');
        return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
    }

    #[Route('/projets/{id}/etapes', name: 'app_projet_etape_creer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function createStage(int $id, Request $request, ProjectRepository $projects, EntityManagerInterface $em, CsrfTokenManagerInterface $csrf): Response
    {
        $project = $projects->find($id) ?? throw $this->createNotFoundException();
        $this->assertCanEditProject($project);
        if (!$csrf->isTokenValid(new CsrfToken('stage_create_'.$id, $request->request->getString('_token')))) {
            $this->addFlash('error', 'Le formulaire a expiré. Réessayez.');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }

        $title = trim($request->request->getString('title'));
        if ($title === '' || (new UnicodeString($title))->length() > 180) {
            $this->addFlash('error', 'Le nom de l’étape est obligatoire (180 caractères maximum).');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }
        $position = max(1, (int) $request->request->get('position', 1));
        $stage = new ProjectStage($project, $title, $position);
        $stage->update($title, trim($request->request->getString('description')) ?: null, 'pending', $position, $this->parseOptionalDate($request->request->getString('due_date')));
        $em->persist($stage);
        $this->syncProjectProgress($project, $em, null, $stage);
        $em->persist(new SiteActivity('Ajout de l’étape « '.$title.' » au projet « '.$project->getName().' »', $this->getUser() instanceof User ? $this->getUser() : null, $project));
        $em->flush();
        $this->addFlash('success', 'L’étape a été ajoutée.');
        return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
    }

    #[Route('/projets/{id}/etapes/{stageId}', name: 'app_projet_etape_modifier', requirements: ['id' => '\d+', 'stageId' => '\d+'], methods: ['POST'])]
    public function editStage(int $id, int $stageId, Request $request, ProjectRepository $projects, EntityManagerInterface $em, CsrfTokenManagerInterface $csrf): Response
    {
        $project = $projects->find($id) ?? throw $this->createNotFoundException();
        $this->assertCanEditProject($project);
        $stage = $em->getRepository(ProjectStage::class)->find($stageId);
        if (!$stage instanceof ProjectStage || $stage->getProject()->getId() !== $id) throw $this->createNotFoundException();

        $action = $request->request->getString('stage_action', 'update');
        $tokenId = $action === 'delete' ? 'stage_delete_'.$stageId : 'stage_edit_'.$stageId;
        if (!$csrf->isTokenValid(new CsrfToken($tokenId, $request->request->getString('_token')))) {
            $this->addFlash('error', 'Le formulaire a expiré. Réessayez.');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }

        if ($action === 'delete') {
            $title = $stage->getTitle();
            $em->remove($stage);
            $this->syncProjectProgress($project, $em, $stageId);
            $em->persist(new SiteActivity('Suppression de l’étape « '.$title.' » du projet « '.$project->getName().' »', $this->getUser() instanceof User ? $this->getUser() : null, $project));
            $em->flush();
            $this->addFlash('success', 'L’étape a été supprimée.');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }

        $title = trim($request->request->getString('title'));
        $status = $request->request->getString('status');
        if ($title === '' || (new UnicodeString($title))->length() > 180 || !in_array($status, ['pending', 'in_progress', 'done'], true)) {
            $this->addFlash('error', 'Vérifiez le nom et le statut de l’étape.');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }
        $stage->update($title, trim($request->request->getString('description')) ?: null, $status, max(1, (int) $request->request->get('position', 1)), $this->parseOptionalDate($request->request->getString('due_date')));
        $this->syncProjectProgress($project, $em);
        $em->persist(new SiteActivity('Modification de l’étape « '.$title.' » du projet « '.$project->getName().' »', $this->getUser() instanceof User ? $this->getUser() : null, $project));
        $em->flush();
        $this->addFlash('success', 'L’étape a été mise à jour.');
        return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
    }

    private function parseOptionalDate(string $date): ?\DateTimeImmutable
    {
        if ($date === '') return null;
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date ? $parsed : null;
    }

    private function syncProjectProgress(Project $project, EntityManagerInterface $em, ?int $excludedStageId = null, ?ProjectStage $includedStage = null): void
    {
        $stages = array_values(array_filter(
            $em->getRepository(ProjectStage::class)->findBy(['project' => $project]),
            static fn (ProjectStage $stage): bool => $stage->getId() !== $excludedStageId,
        ));
        if ($includedStage !== null && $includedStage->getId() === null) $stages[] = $includedStage;
        if ($stages !== []) {
            $completed = count(array_filter($stages, static fn (ProjectStage $stage): bool => $stage->getStatus() === 'done'));
            $project->setProgress((int) round($completed * 100 / count($stages)));
        } else {
            $project->setProgress(0);
        }
    }

    #[Route('/projets/{id}/supprimer', name: 'app_projet_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function deleteProject(int $id, Request $request, ProjectRepository $projects, EntityManagerInterface $em, CsrfTokenManagerInterface $csrf): Response
    {
        $project = $projects->find($id) ?? throw $this->createNotFoundException();
        $this->assertCanEditProject($project);
        if (!$csrf->isTokenValid(new CsrfToken('project_delete_'.$id, $request->request->getString('_token')))) {
            $this->addFlash('error', 'Le formulaire a expiré. Réessayez.');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }
        $name = $project->getName();
        foreach ($em->getRepository(ProjectDocument::class)->findBy(['project' => $project]) as $document) {
            $path = $this->projectFilesDirectory.DIRECTORY_SEPARATOR.$id.DIRECTORY_SEPARATOR.$document->getStorageName();
            if (is_file($path)) unlink($path);
        }
        $directory = $this->projectFilesDirectory.DIRECTORY_SEPARATOR.$id;
        if (is_dir($directory)) @rmdir($directory);
        $em->remove($project);
        $em->persist(new SiteActivity('Suppression du projet « '.$name.' »', $this->getUser() instanceof User ? $this->getUser() : null, $project));
        $em->flush();
        $this->addFlash('success', 'Le projet a été supprimé.');
        return $this->redirectToRoute('app_projets');
    }

    private function assertCanEditProject(Project $project): void
    {
        if ($this->isGranted('ROLE_ADMIN')) return;
        if ($this->isGranted('ROLE_ASSISTANT') && !$this->isGranted('ROLE_DEVELOPER')) throw $this->createAccessDeniedException('Les assistants peuvent modifier l’avancement et les rapports, pas les étapes du projet.');
        $user = $this->getUser();
        if (!$this->isGranted('ROLE_DEVELOPER') || !$user instanceof User || !in_array($user->getId(), $project->getDeveloperIds(), true)) throw $this->createAccessDeniedException();
    }

    private function assertCanUpdateProgress(Project $project): void
    {
        if ($this->isGranted('ROLE_ADMIN') || $this->isGranted('ROLE_ASSISTANT')) return;
        $user = $this->getUser();
        if (!$this->isGranted('ROLE_DEVELOPER') || !$user instanceof User || !in_array($user->getId(), $project->getDeveloperIds(), true)) throw $this->createAccessDeniedException();
    }
}
