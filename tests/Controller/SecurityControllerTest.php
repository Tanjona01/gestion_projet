<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Client;
use App\Entity\ClientInvitation;
use App\Entity\Project;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

class SecurityControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private string $invitationToken = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->client->disableReboot();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $client = new Client('Tsiky Voyages');
        $otherClient = new Client('Ravinala SARL');
        $entityManager->persist($client);
        $entityManager->persist($otherClient);
        $entityManager->persist(new Project($client, 'Application de réservation', 'review', 90, new \DateTimeImmutable('2026-12-30'), 'bleu', 'TV'));
        $entityManager->persist(new Project($otherClient, 'Site vitrine Hôtel Ravinala', 'in_progress', 65, new \DateTimeImmutable('2027-01-15'), 'violet', 'HR'));
        $entityManager->persist(new ClientInvitation($client, 'tanjona@example.com', hash('sha256', $this->invitationToken), new \DateTimeImmutable('+7 days')));
        $entityManager->flush();
    }

    public function testAccountsWithoutAnExplicitRoleAreDevelopers(): void
    {
        self::assertSame(['ROLE_DEVELOPER'], (new User('staff@example.com', 'Équipe Atelier'))->getRoles());
    }

    public function testDevelopersCanAccessProjectRoutes(): void
    {
        $developer = new User('developer@example.com', 'Développeur Atelier');
        $developer->setRoles(['ROLE_DEVELOPER']);
        $developer->setPassword('hashed-password');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($developer);
        $entityManager->flush();

        $this->client->loginUser($developer);
        $this->client->request('GET', '/projets');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.help-card');
    }

    public function testAnonymousVisitorsAreRedirectedToLogin(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseRedirects('/connexion');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('body.auth-login-page');
        self::assertSelectorExists('[data-password-toggle][aria-controls="password"]');
        self::assertSelectorExists('[data-password-icon-show]:not([hidden])');
        self::assertSelectorExists('[data-password-icon-hide][hidden]');
        self::assertSelectorTextContains('h2', 'Connectez-vous');
    }

    public function testAUserCanRegisterAndLogIn(): void
    {
        $registerPath = '/inscription/'.$this->invitationToken;
        $crawler = $this->client->request('GET', $registerPath);
        $csrfToken = $crawler->filter('input[name="_token"]')->attr('value');

        $this->client->request('POST', $registerPath, [
            '_token' => $csrfToken,
            'full_name' => 'Tanjona Rakoto',
            'password' => 'motdepasse-securise',
            'password_confirmation' => 'motdepasse-securise',
        ]);

        self::assertResponseRedirects('/connexion');
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('[role="status"]', 'Votre compte client est prêt');

        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'tanjona@example.com']);
        self::assertNotNull($user);
        self::assertNotSame('motdepasse-securise', $user->getPassword());
        self::assertSame('Tsiky Voyages', $user->getClient()?->getName());
        self::assertSame(['ROLE_CLIENT'], $user->getRoles());

        $this->client->request('GET', $registerPath);
        self::assertResponseStatusCodeSame(404);

        $loginToken = $crawler->filter('input[name="_csrf_token"]')->attr('value');
        $this->client->request('POST', '/connexion', [
            'email' => 'tanjona@example.com',
            'password' => 'motdepasse-securise',
            '_csrf_token' => $loginToken,
        ]);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertResponseRedirects('/espace-client');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.user strong', 'Tanjona Rakoto');
        self::assertSelectorTextContains('.client-project-info h3', 'Application de réservation');
        self::assertSelectorCount(1, '.client-project-card');
        self::assertSelectorExists('.help-card');
        self::assertSelectorExists('[data-client-projects-link][href="/espace-client#mes-projets"]');
        self::assertSelectorExists('#mes-projets');
        self::assertStringNotContainsString('Hôtel Ravinala', $this->client->getResponse()->getContent());

        $this->client->request('GET', '/projets/1');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Application de réservation');

        $this->client->request('GET', '/projets/2');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/projets');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/deconnexion');
        self::assertResponseRedirects('/connexion');
        $this->client->followRedirect();
        self::assertSelectorTextContains('h2', 'Connectez-vous');
    }

    public function testRegistrationRejectsMismatchedPasswords(): void
    {
        $registerPath = '/inscription/'.$this->invitationToken;
        $crawler = $this->client->request('GET', $registerPath);
        $csrfToken = $crawler->filter('input[name="_token"]')->attr('value');

        $this->client->request('POST', $registerPath, [
            '_token' => $csrfToken,
            'full_name' => 'Tanjona Rakoto',
            'password' => 'motdepasse-securise',
            'password_confirmation' => 'different-password',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.alert-error', 'Les mots de passe ne correspondent pas.');
    }
}
