<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
#[ORM\UniqueConstraint(name: 'UNIQ_APP_USER_EMAIL_VERIFICATION_TOKEN', columns: ['email_verification_token'])]
#[ORM\Index(name: 'IDX_APP_USER_CLIENT', columns: ['client_id'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    #[ORM\Column(length: 120)]
    private string $fullName;

    #[ORM\ManyToOne(targetEntity: Client::class, inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Client $client = null;

    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    #[ORM\Column(length: 255)]
    private string $password;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(options: ['default' => true])]
    private bool $emailVerified = true;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $emailVerificationToken = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $emailVerificationExpiresAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $profileImagePath = null;

    public function __construct(string $email, string $fullName)
    {
        $this->email = $email;
        $this->fullName = $fullName;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }
    public function setEmail(string $email): void { $this->email = mb_strtolower(trim($email)); }

    public function getFullName(): string
    {
        return $this->fullName;
    }
    public function setFullName(string $fullName): void { $this->fullName = trim($fullName); }

    public function getProfileImagePath(): ?string { return $this->profileImagePath; }
    public function setProfileImagePath(?string $path): void { $this->profileImagePath = $path; }

    public function getClient(): ?Client
    {
        return $this->client;
    }

    public function setClient(?Client $client): void
    {
        if ($this->client === $client) return;
        $previous = $this->client;
        $this->client = $client;
        $previous?->getUsers()->removeElement($this);
        if ($client && !$client->getUsers()->contains($this)) $client->getUsers()->add($this);
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return $this->roles === [] ? ['ROLE_DEVELOPER'] : array_values(array_unique($this->roles));
    }

    public function isClientRole(): bool
    {
        return in_array('ROLE_CLIENT', $this->roles, true);
    }

    public function isAssistantRole(): bool
    {
        return in_array('ROLE_ASSISTANT', $this->roles, true);
    }

    public function isDeveloperRole(): bool
    {
        return in_array('ROLE_DEVELOPER', $this->getRoles(), true);
    }

    public function setRoles(array $roles): void
    {
        $this->roles = $roles;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerified;
    }

    public function setEmailVerified(bool $emailVerified): void
    {
        $this->emailVerified = $emailVerified;
    }

    public function getEmailVerificationToken(): ?string
    {
        return $this->emailVerificationToken;
    }

    public function getEmailVerificationExpiresAt(): ?\DateTimeImmutable
    {
        return $this->emailVerificationExpiresAt;
    }

    public function setEmailVerification(string $tokenHash, \DateTimeImmutable $expiresAt): void
    {
        $this->emailVerified = false;
        $this->emailVerificationToken = $tokenHash;
        $this->emailVerificationExpiresAt = $expiresAt;
    }

    public function markEmailVerified(): void
    {
        $this->emailVerified = true;
        $this->emailVerificationToken = null;
        $this->emailVerificationExpiresAt = null;
    }

    public function eraseCredentials(): void
    {
    }
}
