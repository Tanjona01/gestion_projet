<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\SiteActivity;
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
        if ($this->getUser() !== null) return $this->redirectToRoute('app_dashboard');
        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/inscription', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request, UserRepository $users, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher, CsrfTokenManagerInterface $csrfTokenManager): Response
    {
        if ($this->getUser() !== null) return $this->redirectToRoute('app_dashboard');

        $firstName = '';
        $lastName = '';
        $email = '';
        $errors = [];
        if ($request->isMethod('POST')) {
            $firstName = trim($request->request->getString('first_name'));
            $lastName = trim($request->request->getString('last_name'));
            $email = strtolower(trim($request->request->getString('email')));
            $password = $request->request->getString('password');
            $passwordConfirmation = $request->request->getString('password_confirmation');

            if (!$csrfTokenManager->isTokenValid(new CsrfToken('register', $request->request->getString('_token')))) $errors[] = 'Votre session a expiré. Rechargez la page puis réessayez.';
            if ($firstName === '' || (new UnicodeString($firstName))->length() > 60) $errors[] = 'Saisissez un prénom valide (60 caractères maximum).';
            if ($lastName === '' || (new UnicodeString($lastName))->length() > 60) $errors[] = 'Saisissez un nom valide (60 caractères maximum).';
            $fullName = trim($firstName.' '.$lastName);
            if ((new UnicodeString($fullName))->length() > 120) $errors[] = 'Le nom complet ne peut pas dépasser 120 caractères.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || (new UnicodeString($email))->length() > 180) $errors[] = 'Saisissez une adresse e-mail valide.';
            if ($email !== '' && $users->findOneBy(['email' => $email]) !== null) $errors[] = 'Un compte existe déjà avec cette adresse e-mail.';
            if ((new UnicodeString($password))->length() < 8 || strlen($password) > 4096) $errors[] = 'Votre mot de passe doit contenir au moins 8 caractères.';
            elseif ($password !== $passwordConfirmation) $errors[] = 'Les mots de passe ne correspondent pas.';

            if ($errors === []) {
                $user = new User($email, $fullName);
                $user->setRoles(['ROLE_CLIENT']);
                $user->setPassword($passwordHasher->hashPassword($user, $password));
                $entityManager->persist($user);
                $entityManager->persist(new SiteActivity('Création du compte client « '.$fullName.' »'));
                try {
                    $entityManager->flush();
                } catch (UniqueConstraintViolationException) {
                    $errors[] = 'Un compte existe déjà avec cette adresse e-mail.';
                }
                if ($errors === []) {
                    $this->addFlash('success', 'Votre compte client est créé. L’équipe pourra ensuite l’associer à votre entreprise.');
                    return $this->redirectToRoute('app_login');
                }
            }
        }

        return $this->render('security/register.html.twig', [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'errors' => $errors,
        ], new Response(status: $errors === [] ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    #[Route('/inscription/{token}', name: 'app_register_invitation_legacy', requirements: ['token' => '[A-Za-z0-9_-]{43}'], methods: ['GET', 'POST'])]
    public function legacyInvitation(string $token): Response
    {
        return $this->redirectToRoute('app_register');
    }
}
