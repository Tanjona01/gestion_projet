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

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagePath = null;

    #[ORM\Column(type: Types::JSON)]
    private array $team = [];

    #[ORM\Column(type: Types::JSON, options: ['default' => '[]'])]
    private array $developerIds = [];

    #[ORM\Column(length: 2048, nullable: true)]
    private ?string $previewUrl = null;

    #[ORM\Column(length: 2048, nullable: true)]
    private ?string $frontPreviewUrl = null;

    #[ORM\Column(length: 2048, nullable: true)]
    private ?string $backPreviewUrl = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    public function __construct(
        Client $client,
        string $name,
        string $status,
        int $progress,
        \DateTimeImmutable $deadline,
        string $color = 'violet',
        string $initials = '',
        array $team = [],
        ?string $previewUrl = null,
    ) {
        $this->client = $client;
        $this->name = $name;
        $this->status = $status;
        $this->progress = $progress;
        $this->deadline = $deadline;
        $this->color = $color;
        $this->initials = $initials;
        $this->team = $team;
        $this->previewUrl = $previewUrl;
        $this->frontPreviewUrl = $previewUrl;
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
    public function setName(string $name): void { $this->name = trim($name); }
    public function setClient(Client $client): void { $this->client = $client; }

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
    public function getImagePath(): ?string { return $this->imagePath; }
    public function setImagePath(?string $path): void { $this->imagePath = $path; }
    public function setInitials(string $initials): void { $this->initials = trim($initials); }

    public function getTeam(): array
    {
        return $this->team;
    }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getFinishedAt(): ?\DateTimeImmutable { return $this->finishedAt; }
    public function setDeadline(\DateTimeImmutable $deadline): void { $this->deadline = $deadline; }
    public function setProgress(int $progress): void { $this->progress = max(0, min(100, $progress)); }
    public function setStatus(string $status): void
    {
        if (!in_array($status, ['pending', 'in_progress', 'beta', 'review', 'done', 'abandoned'], true)) throw new \InvalidArgumentException('Unsupported project status.');
        $this->status = $status;
        $this->finishedAt = $status === 'done' ? ($this->finishedAt ?? new \DateTimeImmutable()) : null;
    }

    public function getPreviewUrl(): ?string { return $this->previewUrl; }
    public function setPreviewUrl(?string $previewUrl): void { $this->previewUrl = $previewUrl; $this->frontPreviewUrl = $previewUrl; }
    public function getFrontPreviewUrl(): ?string { return $this->frontPreviewUrl ?? $this->previewUrl; }
    public function setFrontPreviewUrl(?string $url): void { $this->frontPreviewUrl = $url; $this->previewUrl = $url; }
    public function getBackPreviewUrl(): ?string { return $this->backPreviewUrl; }
    public function setBackPreviewUrl(?string $url): void { $this->backPreviewUrl = $url; }
    public function getDeveloperIds(): array { return $this->developerIds; }
    public function setDeveloperIds(array $developerIds): void { $this->developerIds = array_values(array_unique(array_map('intval', $developerIds))); }
}
