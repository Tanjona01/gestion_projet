<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'pending_client_registration')]
#[ORM\UniqueConstraint(name: 'UNIQ_PENDING_CLIENT_REGISTRATION_EMAIL', columns: ['email'])]
#[ORM\UniqueConstraint(name: 'UNIQ_PENDING_CLIENT_REGISTRATION_TOKEN', columns: ['verification_token'])]
class PendingClientRegistration
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(length: 120)]
    private string $fullName;

    #[ORM\Column(length: 255)]
    private string $passwordHash;

    #[ORM\Column(length: 64)]
    private string $verificationToken;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $expiresAt;

    public function __construct(string $email, string $fullName, string $passwordHash, string $verificationToken, \DateTimeImmutable $expiresAt)
    {
        $this->email = $email;
        $this->fullName = $fullName;
        $this->passwordHash = $passwordHash;
        $this->verificationToken = $verificationToken;
        $this->expiresAt = $expiresAt;
    }

    public function getEmail(): string { return $this->email; }
    public function getFullName(): string { return $this->fullName; }
    public function getPasswordHash(): string { return $this->passwordHash; }
    public function getVerificationToken(): string { return $this->verificationToken; }
    public function getExpiresAt(): \DateTimeImmutable { return $this->expiresAt; }

    public function renew(string $fullName, string $passwordHash, string $verificationToken, \DateTimeImmutable $expiresAt): void
    {
        $this->fullName = $fullName;
        $this->passwordHash = $passwordHash;
        $this->verificationToken = $verificationToken;
        $this->expiresAt = $expiresAt;
    }
}
