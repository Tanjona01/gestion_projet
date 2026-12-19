<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\ClientInvitationRepository;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\String\UnicodeString;

class SecurityController extends AbstractController
{
    #[Route('/deconnexion', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('The logout route is handled by the security firewall.');
    }

    #[Route('/connexion', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('app_dashboard');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/inscription/{token}', name: 'app_register', requirements: ['token' => '[A-Za-z0-9_-]{43}'], methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        string $token,
        ClientInvitationRepository $invitations,
        UserRepository $users,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        CsrfTokenManagerInterface $csrfTokenManager,
    ): Response {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('app_dashboard');
        }

        $invitation = $invitations->findOneBy(['tokenHash' => hash('sha256', $token)]);
        if ($invitation === null || !$invitation->isUsableAt(new \DateTimeImmutable())) {
            throw $this->createNotFoundException('This client invitation is invalid or has expired.');
        }

        $fullName = '';
        $email = $invitation->getEmail();
        $errors = [];

        if ($request->isMethod('POST')) {
            $fullName = trim($request->request->getString('full_name'));
            $password = $request->request->getString('password');
            $passwordConfirmation = $request->request->getString('password_confirmation');
            $token = $request->request->getString('_token');

            if (!$csrfTokenManager->isTokenValid(new CsrfToken('register', $token))) {
                $errors[] = 'Votre session a expiré. Rechargez la page puis réessayez.';
            }
            if ($fullName === '' || (new UnicodeString($fullName))->length() > 120) {
                $errors[] = 'Saisissez votre nom (120 caractères maximum).';
            }
            if ($users->findOneBy(['email' => $email]) !== null) {
                $errors[] = 'Un compte existe déjà avec cette adresse e-mail.';
            }
            if ((new UnicodeString($password))->length() < 8 || \strlen($password) > 4096) {
                $errors[] = 'Votre mot de passe doit contenir au moins 8 caractères.';
            } elseif ($password !== $passwordConfirmation) {
                $errors[] = 'Les mots de passe ne correspondent pas.';
            }

            if ($errors === []) {
                $user = new User($email, $fullName);
                $user->setClient($invitation->getClient());
                $user->setRoles(['ROLE_CLIENT']);
                $user->setPassword($passwordHasher->hashPassword($user, $password));
                $entityManager->persist($user);
                $invitation->markUsedAt(new \DateTimeImmutable());

                try {
                    $entityManager->flush();
                } catch (UniqueConstraintViolationException) {
                    $errors[] = 'Un compte existe déjà avec cette adresse e-mail.';
                }

                if ($errors === []) {
                    $this->addFlash('success', 'Votre compte client est prêt. Connectez-vous pour retrouver vos projets.');

                    return $this->redirectToRoute('app_login');
                }
            }
        }

        return $this->render('security/register.html.twig', [
            'full_name' => $fullName,
            'email' => $email,
            'client_name' => $invitation->getClient()->getName(),
            'errors' => $errors,
        ], new Response(status: $errors === [] ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY));
    }
}
