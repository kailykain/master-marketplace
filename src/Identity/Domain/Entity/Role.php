<?php

declare(strict_types=1);

namespace App\Identity\Domain\Entity;

use App\Identity\Domain\Enum\PermissionCode;
use App\Identity\Infrastructure\Doctrine\Repository\RoleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RoleRepository::class)]
#[ORM\Table(name: 'roles')]
#[ORM\UniqueConstraint(name: 'uniq_roles_code', columns: ['code'])]
final class Role
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 64)]
    #[Assert\Regex(pattern: '/^ROLE_[A-Z0-9_]+$/', message: 'Код роли должен соответствовать формату ROLE_NAME.')]
    private string $code;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private string $name;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $description = null;

    #[ORM\Column]
    private bool $isSystem;

    /**
     * @var list<string> коды прав PermissionCode
     */
    #[ORM\Column(type: 'json')]
    private array $permissions = [];

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class, mappedBy: 'roles')]
    private Collection $users;

    public function __construct(
        string $code,
        string $name,
        ?string $description = null,
        bool $isSystem = false,
    ) {
        $this->code = $code;
        $this->name = $name;
        $this->description = $description;
        $this->isSystem = $isSystem;
        $this->createdAt = new \DateTimeImmutable();
        $this->users = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function isSystem(): bool
    {
        return $this->isSystem;
    }

    /**
     * @return list<string>
     */
    public function getPermissions(): array
    {
        return $this->permissions;
    }

    /**
     * @param array<int, string|PermissionCode> $permissions
     */
    public function setPermissions(array $permissions): void
    {
        $codes = [];

        foreach ($permissions as $permission) {
            $code = $permission instanceof PermissionCode ? $permission->value : $permission;

            if (null !== PermissionCode::tryFrom($code)) {
                $codes[] = $code;
            }
        }

        $this->permissions = array_values(array_unique($codes));
    }

    public function hasPermission(string $code): bool
    {
        return \in_array($code, $this->permissions, true);
    }

    public function grantPermission(PermissionCode $permission): void
    {
        if (!$this->hasPermission($permission->value)) {
            $this->permissions[] = $permission->value;
        }
    }

    public function revokePermission(PermissionCode $permission): void
    {
        $this->permissions = array_values(array_filter(
            $this->permissions,
            static fn (string $code): bool => $code !== $permission->value,
        ));
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return Collection<int, User>
     */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
