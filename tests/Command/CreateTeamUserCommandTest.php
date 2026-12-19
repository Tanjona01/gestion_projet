<?php

namespace App\Tests\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class CreateTeamUserCommandTest extends KernelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testItRequiresInteractivePasswordEntry(): void
    {
        $application = new Application(static::$kernel);
        $command = $application->find('app:team-user:create');
        $tester = new CommandTester($command);

        self::assertSame(Command::FAILURE, $tester->execute([
            'email' => 'developer@example.com',
            'fullName' => 'Developer Example',
            'role' => 'developer',
        ], ['interactive' => false]));
        self::assertStringContainsString('interactively', $tester->getDisplay());
        self::assertNull(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'developer@example.com']));
    }

    public function testItRejectsRolesOutsideDeveloperAndAdmin(): void
    {
        $application = new Application(static::$kernel);
        $command = $application->find('app:team-user:create');
        $tester = new CommandTester($command);

        self::assertSame(Command::INVALID, $tester->execute([
            'email' => 'client@example.com',
            'fullName' => 'Client Example',
            'role' => 'client',
        ], ['interactive' => false]));
    }
}
