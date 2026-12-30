<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\ProjectDocument;
use App\Entity\ProjectStage;
use App\Entity\SiteActivity;
use App\Entity\User;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\String\UnicodeString;

class ProjectFileController extends AbstractController
{
    private const ALLOWED_EXTENSIONS = [
        'report' => ['pdf', 'doc', 'docx', 'odt', 'txt', 'csv'],
        'source' => ['zip', 'tar', 'gz', 'tgz', '7z'],
        'database' => ['sql', 'dump', 'backup', 'gz', 'zip'],
    ];

    public function __construct(private readonly string $projectFilesDirectory)
    {
    }

    #[Route('/projets/{id}/fichiers', name: 'app_projet_fichier_importer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function upload(int $id, Request $request, ProjectRepository $projects, EntityManagerInterface $em, CsrfTokenManagerInterface $csrf): Response
    {
        $project = $projects->find($id) ?? throw $this->createNotFoundException();
        $this->assertProjectAccess($project);
        $kind = $request->request->getString('kind');
        $assistantOnly = $this->isGranted('ROLE_ASSISTANT') && !$this->isGranted('ROLE_DEVELOPER');
        if (($assistantOnly && $kind !== 'report') || (!$assistantOnly && !$this->isGranted('ROLE_DEVELOPER'))) throw $this->createAccessDeniedException();
        if (!$csrf->isTokenValid(new CsrfToken('project_file_'.$id, $request->request->getString('_token')))) {
            $this->addFlash('error', 'Le formulaire a expiré. Réessayez.');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }
        $file = $request->files->get('file');
        if (!in_array($kind, array_keys(self::ALLOWED_EXTENSIONS), true) || !$file instanceof UploadedFile || !$file->isValid()) {
            $this->addFlash('error', 'Choisissez un fichier valide et son type.');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }
        if (($file->getSize() ?? 0) > 50 * 1024 * 1024) {
            $this->addFlash('error', 'La taille maximale d’un fichier est de 50 Mo.');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, self::ALLOWED_EXTENSIONS[$kind], true)) {
            $this->addFlash('error', 'Ce format de fichier n’est pas accepté pour cette catégorie.');
            return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
        }

        $directory = $this->projectFilesDirectory.DIRECTORY_SEPARATOR.$id;
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to prepare private project storage.');
        }
        $storageName = bin2hex(random_bytes(24)).'.'.$extension;
        $fileSize = (int) $file->getSize();
        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
        $originalName = (new UnicodeString(basename($file->getClientOriginalName())))->slice(0, 255)->toString();
        try {
            $file->move($directory, $storageName);
        } catch (FileException $exception) {
            throw new \RuntimeException('Unable to store project file.', previous: $exception);
        }

        $document = new ProjectDocument($project, $kind, $originalName, $storageName, $mimeType, $fileSize);
        $em->persist($document);
        $label = ['report' => 'rapport', 'source' => 'code source', 'database' => 'base de données'][$kind];
        $em->persist(new SiteActivity('Import du '.$label.' pour « '.$project->getName().' »', $this->getUser() instanceof User ? $this->getUser() : null, $project));
        $em->flush();
        $this->addFlash('success', 'Le fichier a été importé dans les documents du projet.');
        return $this->redirectToRoute('app_projet_detail', ['id' => $id]);
    }

    #[Route('/projets/{id}/fichiers/{documentId}', name: 'app_projet_fichier_telecharger', requirements: ['id' => '\d+', 'documentId' => '\d+'], methods: ['GET'])]
    public function download(int $id, int $documentId, ProjectRepository $projects, EntityManagerInterface $em): Response
    {
        $project = $projects->find($id) ?? throw $this->createNotFoundException();
        $this->assertProjectAccess($project);
        $document = $em->getRepository(ProjectDocument::class)->find($documentId);
        if (!$document instanceof ProjectDocument || $document->getProject()->getId() !== $id) throw $this->createNotFoundException();
        if ($this->isGranted('ROLE_ASSISTANT') && !$this->isGranted('ROLE_DEVELOPER') && $document->getKind() !== 'report') throw $this->createNotFoundException();
        $path = $this->projectFilesDirectory.DIRECTORY_SEPARATOR.$id.DIRECTORY_SEPARATOR.$document->getStorageName();
        if (!is_file($path)) throw $this->createNotFoundException();
        $response = new BinaryFileResponse($path);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Content-Type', $document->getMimeType());
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $document->getOriginalName());
        return $response;
    }

    #[Route('/projets/{id}/rapport', name: 'app_projet_rapport', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function report(int $id, ProjectRepository $projects, EntityManagerInterface $em): Response
    {
        $project = $projects->find($id) ?? throw $this->createNotFoundException();
        $this->assertProjectAccess($project);
        $stages = $em->getRepository(ProjectStage::class)->findBy(['project' => $project], ['position' => 'ASC']);
        $status = ['pending' => 'En attente', 'in_progress' => 'En cours', 'review' => 'Bêta', 'beta' => 'Bêta', 'done' => 'Terminé', 'abandoned' => 'Abandonné'][$project->getStatus()] ?? $project->getStatus();
        $lines = [
            'RAPPORT DE PROJET',
            'Projet : '.$project->getName(),
            'Entreprise : '.$project->getClient()->getName(),
            'Statut : '.$status,
            'Avancement : '.$project->getProgress().'% ',
            'Créé le : '.$project->getCreatedAt()->format('d/m/Y'),
            'Date limite : '.$project->getDeadline()->format('d/m/Y'),
            'Date de fin : '.($project->getFinishedAt()?->format('d/m/Y') ?? 'Projet non terminé'),
            '',
            'ÉTAPES',
        ];
        foreach ($stages as $stage) {
            $lines[] = sprintf('%d. %s — %s%s', $stage->getPosition(), $stage->getTitle(), $stage->getStatus(), $stage->getDueDate() ? ' — échéance '.$stage->getDueDate()->format('d/m/Y') : '');
            if ($stage->getDescription()) $lines[] = '   '.$stage->getDescription();
        }
        $response = new Response(implode("\r\n", $lines));
        $response->headers->set('Content-Type', 'text/plain; charset=UTF-8');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'rapport-projet-'.$id.'.txt'));
        return $response;
    }

    private function assertProjectAccess(Project $project): void
    {
        $user = $this->getUser();
        if ($this->isGranted('ROLE_CLIENT') && (!$user instanceof User || $user->getClient()?->getId() !== $project->getClient()->getId())) {
            throw $this->createNotFoundException();
        }
        if ($this->isGranted('ROLE_DEVELOPER') && !$this->isGranted('ROLE_ADMIN') && (!$user instanceof User || !in_array($user->getId(), $project->getDeveloperIds(), true))) throw $this->createNotFoundException();
        if (!$this->isGranted('ROLE_CLIENT') && !$this->isGranted('ROLE_DEVELOPER') && !$this->isGranted('ROLE_ASSISTANT')) throw $this->createAccessDeniedException();
    }
}
