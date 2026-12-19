<?php

namespace App\Entity;

use App\Repository\ProjectRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProjectRepository::class)]
#[ORM\Table(name: 'project')]
#[ORM\Index(name: 'IDX_PROJECT_CLIENT', columns: ['client_id'])]
class Project
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Client::class, inversedBy: 'projects')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Client $client;

    #[ORM\Column(length: 180)]
    private string $name;

    #[ORM\Column(length: 24)]
    private string $status;

    #[ORM\Column]
    private int $progress;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $deadline;

    #[ORM\Column(length: 20)]
    private string $color;

    #[ORM\Column(length: 4)]
    private string $initials;

    #[ORM\Column(type: Types::JSON)]
    private array $team = [];

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        Client $client,
        string $name,
        string $status,
        int $progress,
        \DateTimeImmutable $deadline,
        string $color = 'violet',
        string $initials = '',
        array $team = [],
    ) {
        $this->client = $client;
        $this->name = $name;
        $this->status = $status;
        $this->progress = $progress;
        $this->deadline = $deadline;
        $this->color = $color;
        $this->initials = $initials;
        $this->team = $team;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getProgress(): int
    {
        return $this->progress;
    }

    public function getDeadline(): \DateTimeImmutable
    {
        return $this->deadline;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function getInitials(): string
    {
        return $this->initials;
    }

    public function getTeam(): array
    {
        return $this->team;
    }
}
