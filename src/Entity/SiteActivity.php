<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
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

    public function __construct(string $description)
    {
        $this->description = (new \Symfony\Component\String\UnicodeString($description))->slice(0, 180)->toString();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getDescription(): string { return $this->description; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
