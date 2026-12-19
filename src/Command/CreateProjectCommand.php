<?php

namespace App\Command;

use App\Entity\Project;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\String\UnicodeString;

#[AsCommand(name: 'app:project:create', description: 'Create a project for a client.')]
class CreateProjectCommand extends Command
{
    public function __construct(
        private readonly ClientRepository $clients,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('clientId', InputArgument::REQUIRED, 'Client ID')
            ->addArgument('name', InputArgument::REQUIRED, 'Project name')
            ->addArgument('deadline', InputArgument::REQUIRED, 'Delivery date (YYYY-MM-DD)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $clientId = filter_var($input->getArgument('clientId'), FILTER_VALIDATE_INT);
        $name = trim((string) $input->getArgument('name'));
        $deadlineInput = (string) $input->getArgument('deadline');
        $deadline = \DateTimeImmutable::createFromFormat('!Y-m-d', $deadlineInput);

        if ($clientId === false || $name === '' || $deadline === false || $deadline->format('Y-m-d') !== $deadlineInput) {
            $io->error('Provide a client ID, project name, and a valid YYYY-MM-DD delivery date.');

            return Command::INVALID;
        }

        $client = $this->clients->find($clientId);
        if ($client === null) {
            $io->error(sprintf('Client %d does not exist.', $clientId));

            return Command::FAILURE;
        }

        $words = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = implode('', array_map(
            static fn (string $word): string => (new UnicodeString($word))->slice(0, 1)->upper()->toString(),
            array_slice($words, 0, 2),
        ));

        $project = new Project($client, $name, 'pending', 0, $deadline, 'violet', $initials);
        $this->entityManager->persist($project);
        $this->entityManager->flush();

        $io->success(sprintf('Project created for %s with ID %d.', $client->getName(), $project->getId()));

        return Command::SUCCESS;
    }
}
