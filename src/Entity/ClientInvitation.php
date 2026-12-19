<?php

namespace App\Entity;

use App\Repository\ClientInvitationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ClientInvitationRepository::class)]
#[ORM\Table(name: 'client_invitation')]
#[ORM\UniqueConstraint(name: 'UNIQ_CLIENT_INVITATION_TOKEN', columns: ['token_hash'])]
#[ORM\Index(name: 'IDX_CLIENT_INVITATION_CLIENT', columns: ['client_id'])]
class ClientInvitation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Client $client;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(length: 64)]
    private string $tokenHash;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $usedAt = null;

    public function __construct(Client $client, string $email, string $tokenHash, \DateTimeImmutable $expiresAt)
    {
        $this->client = $client;
        $this->email = $email;
        $this->tokenHash = $tokenHash;
        $this->expiresAt = $expiresAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isUsableAt(\DateTimeImmutable $date): bool
    {
        return $this->usedAt === null && $this->expiresAt > $date;
    }

    public function markUsedAt(\DateTimeImmutable $date): void
    {
        $this->usedAt = $date;
    }
}
