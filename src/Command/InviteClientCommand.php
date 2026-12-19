<?php

namespace App\Command;

use App\Entity\ClientInvitation;
use App\Repository\ClientRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:client:invite', description: 'Invite a contact to a client organization.')]
class InviteClientCommand extends Command
{
    public function __construct(
        private readonly ClientRepository $clients,
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Contact email address')
            ->addArgument('clientId', InputArgument::REQUIRED, 'Client ID');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim((string) $input->getArgument('email')));
        $clientId = filter_var($input->getArgument('clientId'), FILTER_VALIDATE_INT);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $clientId === false) {
            $io->error('Provide a valid email address and client ID.');

            return Command::INVALID;
        }

        $client = $this->clients->find($clientId);
        if ($client === null) {
            $io->error(sprintf('Client %d does not exist.', $clientId));

            return Command::FAILURE;
        }

        if ($this->users->findOneBy(['email' => $email]) !== null) {
            $io->error('This email address already has an account.');

            return Command::FAILURE;
        }

        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $invitation = new ClientInvitation(
            $client,
            $email,
            hash('sha256', $token),
            new \DateTimeImmutable('+7 days'),
        );
        $this->entityManager->persist($invitation);
        $this->entityManager->flush();

        $io->success(sprintf('Invitation created for %s at %s.', $email, $client->getName()));
        $io->writeln('Share this one-time link within 7 days:');
        $io->writeln('/inscription/'.$token);

        return Command::SUCCESS;
    }
}
