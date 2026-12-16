<?php

declare(strict_types=1);

namespace App\Identity\Domain\Entity;

use App\Identity\Domain\Constraint\UniqueUserEmail;
use App\Identity\Domain\Enum\RoleCode;
use App\Identity\Domain\Enum\UserStatus;
use App\Identity\Infrastructure\Doctrine\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\Index(name: 'idx_users_status', columns: ['status'])]
#[ORM\HasLifecycleCallbacks]
final class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    #[UniqueUserEmail]
    private string $email;

    /**
     * @var Collection<int, Role>
     */
    #[ORM\ManyToMany(targetEntity: Role::class, inversedBy: 'users')]
    #[ORM\JoinTable(name: 'user_roles')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'role_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $roles;

    #[ORM\Column(length: 255)]
    private string $password;

    #[ORM\Column(length: 16, enumType: UserStatus::class)]
    private UserStatus $status = UserStatus::ACTIVE;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    private ?string $plainPassword = null;

    public function __construct(string $email = '', string $password = '')
    {
        $this->email = self::normalizeEmail($email);
        $this->password = $password;
        $this->roles = new ArrayCollection();

        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function changeEmail(string $email): void
    {
        $this->setEmail($email);
    }

    public function setEmail(string $email): void
    {
        $this->email = self::normalizeEmail($email);
    }

    /**
     * @return non-empty-string
     */
    public function getUserIdentifier(): string
    {
        if ('' === $this->email) {
            throw new \LogicException('Email пользователя не может быть пустым.');
        }

        return $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        $codes = [];

        foreach ($this->roles as $role) {
            $codes[] = $role->getCode();
        }

        $codes[] = RoleCode::USER->value;

        return array_values(array_unique($codes));
    }

    /**
     * @return Collection<int, Role>
     */
    public function getRoleEntities(): Collection
    {
        return $this->roles;
    }

    public function addRole(Role $role): void
    {
        if (!$this->roles->contains($role)) {
            $this->roles->add($role);
        }
    }

    public function removeRole(Role $role): void
    {
        $this->roles->removeElement($role);
    }

    public function hasRole(string $code): bool
    {
        return \in_array($code, $this->getRoles(), true);
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function getStatus(): UserStatus
    {
        return $this->status;
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isDeleted(): bool
    {
        return $this->status->isDeleted();
    }

    public function activate(): void
    {
        if (!$this->isDeleted()) {
            $this->status = UserStatus::ACTIVE;
        }
    }

    public function block(): void
    {
        if (!$this->isDeleted()) {
            $this->status = UserStatus::BLOCKED;
        }
    }

    public function markDeleted(): void
    {
        $this->status = UserStatus::DELETED;
        $this->deletedAt = new \DateTimeImmutable();
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): void
    {
        $this->plainPassword = null === $plainPassword || '' === $plainPassword ? null : $plainPassword;
    }

    public function erasePlainPassword(): void
    {
        $this->plainPassword = null;
    }

    public function setStatus(?UserStatus $status): void
    {
        if (null === $status) {
            return;
        }

        match ($status) {
            UserStatus::ACTIVE => $this->activate(),
            UserStatus::BLOCKED => $this->block(),
            UserStatus::DELETED => $this->markDeleted(),
        };
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->email;
    }

    private static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
