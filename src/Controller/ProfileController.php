<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\SiteActivity;
use App\Service\ImageUploader;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use App\Repository\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Doctrine\ORM\EntityManagerInterface;

final class ProfileController extends AbstractController
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger,
        private readonly string $mailerFrom,
        private readonly string $mailerDsn,
    ) {
    }

    #[Route('/mon-profil', name: 'app_profile', methods: ['GET', 'POST'])]
    public function index(Request $request, UserRepository $users, EntityManagerInterface $em, CsrfTokenManagerInterface $csrf, UserPasswordHasherInterface $passwordHasher, ImageUploader $images): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) throw $this->createAccessDeniedException();

        $form = ['full_name' => $user->getFullName(), 'email' => $user->getEmail()];
        $errors = [];
        if ($request->isMethod('POST')) {
            $form['full_name'] = trim($request->request->getString('full_name'));
            $form['email'] = mb_strtolower(trim($request->request->getString('email')));
            $currentPassword = $request->request->getString('current_password');
            $newPassword = $request->request->getString('new_password');
            $passwordConfirmation = $request->request->getString('password_confirmation');

            if (!$csrf->isTokenValid(new CsrfToken('profile_edit', $request->request->getString('_token')))) $errors[] = 'Le formulaire a expiré. Rechargez la page.';
            if ($form['full_name'] === '' || mb_strlen($form['full_name']) > 120) $errors[] = 'Saisissez un nom complet valide (120 caractères maximum).';
            if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 180) $errors[] = 'Saisissez une adresse e-mail valide.';
            $existingUser = $users->findOneBy(['email' => $form['email']]);
            if ($existingUser instanceof User && $existingUser->getId() !== $user->getId()) $errors[] = 'Cette adresse e-mail est déjà utilisée.';

            $emailChanged = $form['email'] !== $user->getEmail();
            $passwordChanged = $newPassword !== '';
            if ($emailChanged || $passwordChanged) {
                if ($currentPassword === '' || !$passwordHasher->isPasswordValid($user, $currentPassword)) $errors[] = 'Saisissez votre mot de passe actuel pour modifier vos identifiants.';
            }
            if ($passwordChanged) {
                if (mb_strlen($newPassword) < 8 || strlen($newPassword) > 4096) $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
                elseif ($newPassword !== $passwordConfirmation) $errors[] = 'La confirmation du mot de passe ne correspond pas.';
            }

            $imagePath = null;
            if ($errors === []) {
                try { $imagePath = $images->store($request->files->get('photo'), 'users'); }
                catch (\Throwable $exception) { $errors[] = $exception->getMessage(); }
            }

            if ($errors === []) {
                $user->setFullName($form['full_name']);
                if ($emailChanged) $user->setEmail($form['email']);
                if ($passwordChanged) $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
                if ($imagePath !== null) $user->setProfileImagePath($imagePath);

                $verificationToken = null;
                if ($emailChanged && $user->isClientRole()) {
                    $verificationToken = bin2hex(random_bytes(32));
                    $user->setEmailVerification(hash('sha256', $verificationToken), new \DateTimeImmutable('+24 hours'));
                }
                $em->persist(new SiteActivity('Modification du profil de '.$user->getFullName(), $user));
                try {
                    $em->flush();
                } catch (UniqueConstraintViolationException) {
                    $errors[] = 'Cette adresse e-mail est déjà utilisée.';
                }

                if ($errors === []) {
                    if ($verificationToken !== null) {
                        if ($this->sendVerificationEmail($user->getEmail(), $user->getFullName(), $verificationToken)) $this->addFlash('success', 'Profil enregistré. Un lien de validation a été envoyé à votre nouvelle adresse.');
                        else $this->addFlash('error', 'Profil enregistré, mais le lien de validation n’a pas pu être envoyé. Demandez un nouvel e-mail depuis la page de connexion.');
                    } else {
                        $this->addFlash('success', 'Votre profil a été mis à jour.');
                    }
                    return $this->redirectToRoute('app_profile');
                }
            }
        }

        return $this->render('profile/index.html.twig', [
            'profileUser' => $user,
            'form' => $form,
            'errors' => $errors,
        ], new Response(status: $errors === [] ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY, headers: ['Cache-Control' => 'no-store, private']));
    }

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

    private function sendVerificationEmail(string $email, string $fullName, string $token): bool
    {
        if (str_starts_with(strtolower($this->mailerDsn), 'null://')) {
            $this->logger->warning('Profile email change needs verification, but MAILER_DSN uses the null transport.');
            return false;
        }
        $url = $this->urlGenerator->generate('app_email_verify', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);
        $safeName = htmlspecialchars($fullName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $message = (new Email())
            ->from($this->mailerFrom)
            ->to($email)
            ->subject('Confirmez votre nouvelle adresse e-mail')
            ->text("Bonjour {$fullName},\n\nConfirmez votre nouvelle adresse e-mail en ouvrant ce lien (valable 24 heures) :\n{$url}")
            ->html("<p>Bonjour {$safeName},</p><p>Confirmez votre nouvelle adresse e-mail pour continuer à utiliser votre espace client.</p><p><a href=\"{$safeUrl}\">Confirmer mon adresse e-mail</a></p><p>Ce lien expire dans 24 heures.</p>");
        try {
            $this->mailer->send($message);
            return true;
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('Profile email-change verification could not be delivered.', ['exception' => $exception]);
            return false;
        }
    }
}
