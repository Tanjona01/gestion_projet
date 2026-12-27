<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'project_document')]
#[ORM\UniqueConstraint(name: 'UNIQ_PROJECT_DOCUMENT_STORAGE', columns: ['storage_name'])]
#[ORM\Index(name: 'IDX_PROJECT_DOCUMENT_PROJECT_KIND', columns: ['project_id', 'kind'])]
class ProjectDocument
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Project::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Project $project;

    #[ORM\Column(length: 24)]
    private string $kind;

    #[ORM\Column(length: 255)]
    private string $originalName;

    #[ORM\Column(length: 80)]
    private string $storageName;

    #[ORM\Column(length: 180)]
    private string $mimeType;

    #[ORM\Column]
    private int $size;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(Project $project, string $kind, string $originalName, string $storageName, string $mimeType, int $size)
    {
        if (!in_array($kind, ['report', 'source', 'database'], true)) throw new \InvalidArgumentException('Unsupported document kind.');
        $this->project = $project;
        $this->kind = $kind;
        $this->originalName = $originalName;
        $this->storageName = $storageName;
        $this->mimeType = $mimeType;
        $this->size = $size;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getProject(): Project { return $this->project; }
    public function getKind(): string { return $this->kind; }
    public function getOriginalName(): string { return $this->originalName; }
    public function getStorageName(): string { return $this->storageName; }
    public function getMimeType(): string { return $this->mimeType; }
    public function getSize(): int { return $this->size; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
