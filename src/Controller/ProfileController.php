<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\SiteActivity;
use App\Service\ImageUploader;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Doctrine\ORM\EntityManagerInterface;

final class ProfileController extends AbstractController
{
    #[Route('/profil/photo', name: 'app_profile_photo', methods: ['POST'])]
    public function photo(Request $request, ImageUploader $images, EntityManagerInterface $em, CsrfTokenManagerInterface $csrf): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) throw $this->createAccessDeniedException();
        if (!$csrf->isTokenValid(new CsrfToken('profile_photo', $request->request->getString('_token')))) {
            $this->addFlash('error', 'Le formulaire a expiré. Réessayez.');
            return $this->redirectToRoute($user->isClientRole() ? 'app_client_dashboard' : 'app_dashboard');
        }
        try {
            $path = $images->store($request->files->get('photo'), 'users');
            if ($path !== null) {
                $user->setProfileImagePath($path);
                $em->persist(new SiteActivity('Modification de la photo de profil de '.$user->getFullName(), $user));
            }
            $em->flush();
            $this->addFlash('success', 'Votre photo de profil a été mise à jour.');
        } catch (\Throwable $exception) {
            $this->addFlash('error', $exception->getMessage());
        }
        return $this->redirectToRoute($user->isClientRole() ? 'app_client_dashboard' : 'app_dashboard');
    }
}
