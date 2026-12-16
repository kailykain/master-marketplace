<?php

declare(strict_types=1);

namespace App\Identity\Application\Service;

use App\Identity\Domain\Entity\Role;
use App\Identity\Domain\Enum\RoleCode;
use App\Identity\Domain\Repository\RoleRepositoryInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Политика иерархии ролей: кто какими ролями может управлять.
 */
final readonly class ManageableRoles
{
    public function __construct(private RoleRepositoryInterface $roles)
    {
    }

    public function maxLevel(UserInterface $user): int
    {
        $max = RoleCode::USER->level();

        foreach ($user->getRoles() as $code) {
            $role = RoleCode::tryFrom($code);

            if (null !== $role && $role->level() > $max) {
                $max = $role->level();
            }
        }

        return $max;
    }

    public function canManageRole(UserInterface $user, RoleCode $role): bool
    {
        return $role->level() <= $this->maxLevel($user);
    }

    /**
     * @return list<RoleCode>
     */
    public function manageableRoleCodes(UserInterface $user): array
    {
        $max = $this->maxLevel($user);

        return array_values(array_filter(
            RoleCode::cases(),
            static fn (RoleCode $role): bool => $role->level() <= $max,
        ));
    }

    public function resolveRole(RoleCode $code): Role
    {
        $role = $this->roles->findOneByCode($code->value);

        if (null === $role) {
            throw new \RuntimeException(\sprintf('Роль %s не найдена. Сначала выполните миграции.', $code->value));
        }

        return $role;
    }
}
