<?php

declare(strict_types=1);

/*
 * This file is part of Pitlane.
 *
 * (c) Maxime Valin
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Entity;

use App\Enum\UserRole;
use App\Repository\UserRepository;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Override;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_user_driver_code', fields: ['driverCode'])]
#[ORM\UniqueConstraint(name: 'uniq_user_email', fields: ['email'])]
final class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const int NAME_MAX_LENGTH = 50;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(length: 20, enumType: UserRole::class)]
    private UserRole $userRole;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private readonly DateTimeImmutable $createdAt;

    /**
     * Display name. Left empty, it is filled from the e-mail's local part when the user is first
     * persisted (see UserIdentityListener); forms require it for new accounts.
     */
    #[ORM\Column(length: self::NAME_MAX_LENGTH)]
    private string $name = '';

    /**
     * Three uppercase letters shown instead of an avatar. Left empty, it is derived from the name
     * when the user is first persisted; it does not follow later renames.
     */
    #[ORM\Column(length: 3)]
    private string $driverCode = '';

    /** Interface language; null follows the instance default language. */
    #[ORM\Column(length: 10, nullable: true)]
    private ?string $locale = null;

    /**
     * @var Collection<int, Server>
     */
    #[ORM\ManyToMany(targetEntity: Server::class)]
    #[ORM\JoinTable(name: 'user_server')]
    private Collection $assignedServers;

    public function __construct(string $email, UserRole $userRole)
    {
        $this->email = $email;
        $this->userRole = $userRole;
        $this->createdAt = new DateTimeImmutable();
        $this->assignedServers = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    #[Override]
    public function getUserIdentifier(): string
    {
        // The email is validated as non-blank before persistence, but its type stays a plain string.
        return $this->email; // @phpstan-ignore return.type
    }

    #[Override]
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getRole(): UserRole
    {
        return $this->userRole;
    }

    public function setRole(UserRole $userRole): static
    {
        $this->userRole = $userRole;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDriverCode(): string
    {
        return $this->driverCode;
    }

    public function setDriverCode(string $driverCode): static
    {
        $this->driverCode = $driverCode;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(?string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function getRoles(): array
    {
        return [$this->userRole->roleName(), 'ROLE_USER'];
    }

    /**
     * @return Collection<int, Server>
     */
    public function getAssignedServers(): Collection
    {
        return $this->assignedServers;
    }

    public function assignServer(Server $server): void
    {
        if (!$this->assignedServers->contains($server)) {
            $this->assignedServers->add($server);
        }
    }

    public function revokeServer(Server $server): void
    {
        $this->assignedServers->removeElement($server);
    }

    /**
     * @param iterable<Server> $servers
     */
    public function setAssignedServers(iterable $servers): static
    {
        $this->assignedServers = new ArrayCollection(array_values([...$servers]));

        return $this;
    }

    public function hasAccessTo(Server $server): bool
    {
        if ($this->hasFullServerAccess()) {
            return true;
        }

        return $this->assignedServers->contains($server);
    }

    /**
     * Owner and admin see every server; operators are scoped to their assigned ones.
     */
    public function hasFullServerAccess(): bool
    {
        return \in_array($this->userRole, [UserRole::Owner, UserRole::Admin], true);
    }
}
