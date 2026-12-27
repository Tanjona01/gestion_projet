<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'project_stage')]
#[ORM\Index(name: 'IDX_PROJECT_STAGE_ORDER', columns: ['project_id', 'position'])]
class ProjectStage
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Project::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Project $project;

    #[ORM\Column(length: 180)]
    private string $title;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 24, options: ['default' => 'pending'])]
    private string $status = 'pending';

    #[ORM\Column]
    private int $position;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dueDate = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    public function __construct(Project $project, string $title, int $position)
    {
        $this->project = $project;
        $this->title = $title;
        $this->position = $position;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getProject(): Project { return $this->project; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): ?string { return $this->description; }
    public function getStatus(): string { return $this->status; }
    public function getPosition(): int { return $this->position; }
    public function getDueDate(): ?\DateTimeImmutable { return $this->dueDate; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getCompletedAt(): ?\DateTimeImmutable { return $this->completedAt; }
    public function update(string $title, ?string $description, string $status, int $position, ?\DateTimeImmutable $dueDate): void
    {
        if (!in_array($status, ['pending', 'in_progress', 'done'], true)) throw new \InvalidArgumentException('Unsupported stage status.');
        $this->title = $title;
        $this->description = $description;
        $this->status = $status;
        $this->position = $position;
        $this->dueDate = $dueDate;
        $this->completedAt = $status === 'done' ? ($this->completedAt ?? new \DateTimeImmutable()) : null;
    }
}
