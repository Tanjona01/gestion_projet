<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\SiteActivity;
use App\Entity\PendingClientRegistration;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\String\UnicodeString;
use Psr\Log\LoggerInterface;

class SecurityController extends AbstractController
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger,
        private readonly string $mailerFrom,
        private readonly string $mailerDsn,
    ) {
    }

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
        ], new Response(headers: ['Cache-Control' => 'no-store, private']));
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
                $token = bin2hex(random_bytes(32));
                $passwordHash = $passwordHasher->hashPassword(new User($email, $fullName), $password);
                $pendingRepository = $entityManager->getRepository(PendingClientRegistration::class);
                $pending = $pendingRepository->findOneBy(['email' => $email]);
                if ($pending instanceof PendingClientRegistration) {
                    $pending->renew($fullName, $passwordHash, hash('sha256', $token), new \DateTimeImmutable('+24 hours'));
                } else {
                    $pending = new PendingClientRegistration($email, $fullName, $passwordHash, hash('sha256', $token), new \DateTimeImmutable('+24 hours'));
                    $entityManager->persist($pending);
                }
                try {
                    $entityManager->flush();
                } catch (UniqueConstraintViolationException) {
                    $errors[] = 'Une inscription est déjà en cours pour cette adresse. Demandez un nouveau lien depuis la connexion.';
                }
                if ($errors === []) {
                    if ($this->sendVerificationEmail($email, $fullName, $token)) {
                        $this->addFlash('success', 'Un lien de vérification a été envoyé. Votre compte sera créé après confirmation de votre adresse e-mail.');
                    } else {
                        $this->addFlash('error', 'L’inscription reste en attente, mais le lien n’a pas pu être envoyé. Configurez le service e-mail, puis demandez un nouveau lien depuis la connexion.');
                    }
                    return $this->redirectToRoute('app_login');
                }
            }
        }

        return $this->render('security/register.html.twig', [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'errors' => $errors,
        ], new Response(status: $errors === [] ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY, headers: ['Cache-Control' => 'no-store, private']));
    }

    #[Route('/verification-email/{token}', name: 'app_email_verify', requirements: ['token' => '[a-f0-9]{64}'], methods: ['GET'])]
    public function verifyEmail(string $token, UserRepository $users, EntityManagerInterface $entityManager): Response
    {
        $tokenHash = hash('sha256', $token);
        $pending = $entityManager->getRepository(PendingClientRegistration::class)->findOneBy(['verificationToken' => $tokenHash]);
        if ($pending instanceof PendingClientRegistration) {
            if ($pending->getExpiresAt() < new \DateTimeImmutable()) {
                $entityManager->remove($pending);
                $entityManager->flush();
                $this->addFlash('error', 'Ce lien de vérification a expiré. Recommencez l’inscription ou demandez un nouveau lien.');
                return $this->redirectToRoute('app_register');
            }
            if ($users->findOneBy(['email' => $pending->getEmail()]) !== null) {
                $entityManager->remove($pending);
                $entityManager->flush();
                $this->addFlash('error', 'Un compte existe déjà pour cette adresse e-mail. Connectez-vous à votre espace.');
                return $this->redirectToRoute('app_login');
            }

            $user = new User($pending->getEmail(), $pending->getFullName());
            $user->setRoles(['ROLE_CLIENT']);
            $user->setPassword($pending->getPasswordHash());
            $user->setEmailVerified(true);
            $entityManager->persist($user);
            $entityManager->remove($pending);
            $entityManager->persist(new SiteActivity('Création du compte client « '.$pending->getFullName().' » après vérification de l’adresse e-mail', $user));
            $entityManager->flush();
            $this->addFlash('success', 'Votre adresse est confirmée et votre compte client est créé. Vous pouvez vous connecter.');

            return $this->redirectToRoute('app_login');
        }

        $user = $users->findOneBy(['emailVerificationToken' => $tokenHash]);
        if (!$user instanceof User || !$user->isClientRole() || !$user->getEmailVerificationExpiresAt() || $user->getEmailVerificationExpiresAt() < new \DateTimeImmutable()) {
            $this->addFlash('error', 'Ce lien de vérification est invalide ou a expiré. Demandez-en un nouveau depuis la page de connexion.');
            return $this->redirectToRoute('app_login');
        }

        $user->markEmailVerified();
        $entityManager->persist(new SiteActivity('Validation de l’adresse e-mail d’un compte client', $user));
        $entityManager->flush();
        $this->addFlash('success', 'Votre adresse e-mail est confirmée. Vous pouvez maintenant vous connecter.');

        return $this->redirectToRoute('app_login');
    }

    #[Route('/verification-email/renvoyer', name: 'app_email_verify_resend', methods: ['POST'])]
    public function resendVerificationEmail(Request $request, UserRepository $users, EntityManagerInterface $entityManager, CsrfTokenManagerInterface $csrfTokenManager): Response
    {
        if (!$csrfTokenManager->isTokenValid(new CsrfToken('resend_verification', $request->request->getString('_token')))) {
            $this->addFlash('error', 'Rechargez la page puis réessayez.');
            return $this->redirectToRoute('app_login');
        }

        $email = strtolower(trim($request->request->getString('email')));
        $user = $users->findOneBy(['email' => $email]);
        $pending = $entityManager->getRepository(PendingClientRegistration::class)->findOneBy(['email' => $email]);
        $sent = false;
        $verificationRequested = false;
        if ($pending instanceof PendingClientRegistration) {
            $verificationRequested = true;
            $token = bin2hex(random_bytes(32));
            $pending->renew($pending->getFullName(), $pending->getPasswordHash(), hash('sha256', $token), new \DateTimeImmutable('+24 hours'));
            $entityManager->flush();
            $sent = $this->sendVerificationEmail($pending->getEmail(), $pending->getFullName(), $token);
        } elseif ($user instanceof User && $user->isClientRole() && !$user->isEmailVerified()) {
            $verificationRequested = true;
            $token = bin2hex(random_bytes(32));
            $user->setEmailVerification(hash('sha256', $token), new \DateTimeImmutable('+24 hours'));
            $entityManager->flush();
            $sent = $this->sendVerificationEmail($user->getEmail(), $user->getFullName(), $token);
        }

        if ($verificationRequested && !$sent && str_starts_with(strtolower($this->mailerDsn), 'null://')) {
            $this->addFlash('error', 'Le service e-mail n’est pas configuré. Définissez MAILER_DSN, puis réessayez.');
        } else {
            $this->addFlash('success', 'Si un compte client non vérifié correspond à cette adresse, un nouveau lien vient d’être envoyé.');
        }

        return $this->redirectToRoute('app_login');
    }

    private function sendVerificationEmail(string $email, string $fullName, string $token): bool
    {
        if (str_starts_with(strtolower($this->mailerDsn), 'null://')) {
            $this->logger->warning('Client verification email was not sent because MAILER_DSN uses the null transport.');
            return false;
        }

        $url = $this->urlGenerator->generate('app_email_verify', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);
        $safeName = htmlspecialchars($fullName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $message = (new Email())
            ->from($this->mailerFrom)
            ->to($email)
            ->subject('Confirmez votre adresse e-mail')
            ->text("Bonjour {$fullName},\n\nConfirmez votre adresse e-mail en ouvrant ce lien (valable 24 heures) :\n{$url}\n\nSi vous n’êtes pas à l’origine de cette inscription, ignorez ce message.")
            ->html("<p>Bonjour {$safeName},</p><p>Confirmez votre adresse e-mail pour activer votre compte client.</p><p><a href=\"{$safeUrl}\">Confirmer mon adresse e-mail</a></p><p>Ce lien expire dans 24 heures. Si vous n’êtes pas à l’origine de cette inscription, ignorez ce message.</p>");

        try {
            $this->mailer->send($message);
            return true;
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('Client verification email could not be delivered.', ['exception' => $exception]);
            return false;
        }
    }

    #[Route('/inscription/{token}', name: 'app_register_invitation_legacy', requirements: ['token' => '[A-Za-z0-9_-]{43}'], methods: ['GET', 'POST'])]
    public function legacyInvitation(string $token): Response
    {
        return $this->redirectToRoute('app_register');
    }
}
