<?php

namespace App\Command;

use App\Entity\Client;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:client:create', description: 'Create a client organization.')]
class CreateClientCommand extends Command
{
    public function __construct(
        private readonly ClientRepository $clients,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('name', InputArgument::REQUIRED, 'Client organization name');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $name = trim((string) $input->getArgument('name'));

        if ($name === '') {
            $io->error('Client name must not be empty.');

            return Command::INVALID;
        }

        if ($this->clients->findOneBy(['name' => $name]) !== null) {
            $io->error('A client with this name already exists.');

            return Command::FAILURE;
        }

        $client = new Client($name);
        $this->entityManager->persist($client);
        $this->entityManager->flush();

        $io->success(sprintf('Client created with ID %d: %s', $client->getId(), $name));

        return Command::SUCCESS;
    }
}
