<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\String\UnicodeString;

#[AsCommand(name: 'app:team-user:create', description: 'Create a developer, assistant, or administrator account.')]
class CreateTeamUserCommand extends Command
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Account email address')
            ->addArgument('fullName', InputArgument::REQUIRED, 'Account holder full name')
            ->addArgument('role', InputArgument::REQUIRED, 'Account role: developer, assistant, or admin');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim((string) $input->getArgument('email')));
        $fullName = trim((string) $input->getArgument('fullName'));
        $role = strtolower(trim((string) $input->getArgument('role')));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || \strlen($email) > 180) {
            $io->error('Provide a valid email address (180 characters maximum).');

            return Command::INVALID;
        }

        if ($fullName === '' || (new UnicodeString($fullName))->length() > 120) {
            $io->error('Provide a full name (120 characters maximum).');

            return Command::INVALID;
        }

        $roles = [
            'developer' => 'ROLE_DEVELOPER',
            'assistant' => 'ROLE_ASSISTANT',
            'admin' => 'ROLE_ADMIN',
        ];
        if (!isset($roles[$role])) {
            $io->error('Role must be "developer", "assistant", or "admin".');

            return Command::INVALID;
        }

        if ($this->users->findOneBy(['email' => $email]) !== null) {
            $io->error('This email address already has an account.');

            return Command::FAILURE;
        }

        if (!$input->isInteractive()) {
            $io->error('Run this command interactively so the password can be entered securely.');

            return Command::FAILURE;
        }

        $password = $io->askHidden('Mot de passe (8 caractères minimum)', static function (?string $answer): string {
            if ($answer === null || (new UnicodeString($answer))->length() < 8 || \strlen($answer) > 4096) {
                throw new \Symfony\Component\Console\Exception\InvalidArgumentException(
                    'Le mot de passe doit contenir au moins 8 caractères.',
                );
            }

            return $answer;
        });
        $passwordConfirmation = $io->askHidden('Confirmez le mot de passe');

        if (!hash_equals($password, $passwordConfirmation)) {
            $io->error('Les mots de passe ne correspondent pas.');

            return Command::FAILURE;
        }

        $user = new User($email, $fullName);
        $user->setRoles([$roles[$role]]);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(\sprintf('Compte %s créé pour %s.', $role, $email));

        return Command::SUCCESS;
    }
}
