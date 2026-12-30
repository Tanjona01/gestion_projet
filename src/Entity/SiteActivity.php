<?php

namespace App\Entity;

use App\Repository\SiteActivityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SiteActivityRepository::class)]
#[ORM\Table(name: 'site_activity')]
#[ORM\Index(name: 'IDX_SITE_ACTIVITY_CREATED', columns: ['created_at'])]
class SiteActivity
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $description;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $actor = null;

    #[ORM\ManyToOne(targetEntity: Project::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Project $project = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $projectImagePath = null;

    public function __construct(string $description, ?User $actor = null, ?Project $project = null)
    {
        $this->description = (new \Symfony\Component\String\UnicodeString($description))->slice(0, 180)->toString();
        $this->createdAt = new \DateTimeImmutable();
        $this->actor = $actor;
        $this->project = $project;
        $this->projectImagePath = $project?->getImagePath();
    }

    public function getDescription(): string { return $this->description; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getActor(): ?User { return $this->actor; }
    public function getProject(): ?Project { return $this->project; }
    public function getProjectImagePath(): ?string { return $this->projectImagePath ?? $this->project?->getImagePath(); }
}
