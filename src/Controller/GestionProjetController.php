<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\User;
use App\Repository\ClientRepository;
use App\Repository\ProjectRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GestionProjetController extends AbstractController
{
    #[Route('/', name: 'app_dashboard')]
    public function dashboard(ProjectRepository $projects): Response
    {
        if ($this->isGranted('ROLE_CLIENT')) {
            return $this->redirectToRoute('app_client_dashboard');
        }

        $projectData = array_map($this->projectData(...), $projects->findAllWithClient());
        $totalProgress = array_sum(array_column($projectData, 'avancement'));

        return $this->render('dashboard.html.twig', [
            'projets' => $projectData,
            'activeCount' => \count(array_filter($projectData, static fn (array $project): bool => $project['statutCode'] !== 'done')),
            'reviewCount' => \count(array_filter($projectData, static fn (array $project): bool => $project['statutCode'] === 'review')),
            'doneCount' => \count(array_filter($projectData, static fn (array $project): bool => $project['statutCode'] === 'done')),
            'averageProgress' => $projectData === [] ? 0 : (int) round($totalProgress / \count($projectData)),
        ]);
    }

    #[Route('/espace-client', name: 'app_client_dashboard')]
    public function espaceClient(ProjectRepository $projects): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || $user->getClient() === null) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('client/dashboard.html.twig', [
            'projets' => array_map($this->projectData(...), $projects->findForClient($user->getClient())),
            'client_name' => $user->getClient()->getName(),
        ]);
    }

    #[Route('/projets', name: 'app_projets')]
    public function liste(ProjectRepository $projects): Response
    {
        return $this->render('projet/liste.html.twig', [
            'projets' => array_map($this->projectData(...), $projects->findAllWithClient()),
        ]);
    }

    #[Route('/projets/{id}', name: 'app_projet_detail', requirements: ['id' => '\d+'])]
    public function detail(int $id, ProjectRepository $projects): Response
    {
        $project = $projects->find($id);
        if ($project === null) {
            throw $this->createNotFoundException();
        }

        $user = $this->getUser();
        if ($this->isGranted('ROLE_CLIENT')
            && (!$user instanceof User || $user->getClient()?->getId() !== $project->getClient()->getId())) {
            throw $this->createNotFoundException();
        }

        return $this->render('projet/detail.html.twig', ['projet' => $this->projectData($project)]);
    }

    #[Route('/clients', name: 'app_clients')]
    public function clients(ClientRepository $clients): Response
    {
        $rows = [];
        foreach ($clients->findBy([], ['name' => 'ASC']) as $client) {
            $project = $client->getProjects()->first() ?: null;
            $rows[] = [
                'id' => $client->getId(),
                'client' => $client->getName(),
                'nombreProjets' => $client->getProjects()->count(),
                'projet' => $project?->getName(),
                'projectId' => $project?->getId(),
            ];
        }

        return $this->render('clients.html.twig', ['clients' => $rows]);
    }

    private function projectData(Project $project): array
    {
        $statuses = [
            'in_progress' => ['En cours', 'progress'],
            'review' => ['À valider', 'review'],
            'pending' => ['En attente', 'pending'],
            'done' => ['Terminé', 'done'],
        ];
        [$status, $statusCode] = $statuses[$project->getStatus()] ?? ['En attente', 'pending'];

        return [
            'id' => $project->getId(),
            'nom' => $project->getName(),
            'client' => $project->getClient()->getName(),
            'initiales' => $project->getInitials(),
            'couleur' => $project->getColor(),
            'statut' => $status,
            'statutCode' => $statusCode,
            'avancement' => $project->getProgress(),
            'echeance' => $project->getDeadline()->format('d/m/Y'),
            'equipe' => $project->getTeam(),
        ];
    }
}
