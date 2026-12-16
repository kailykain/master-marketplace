<?php

declare(strict_types=1);

namespace App\Identity\Domain\Service;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\RoleCode;

final readonly class RoleHierarchy
{
    public function maxLevel(User $user): int
    {
        $level = RoleCode::USER->level();

        foreach ($user->getRoles() as $code) {
            $role = RoleCode::tryFrom($code);

            if (null !== $role) {
                $level = max($level, $role->level());
            }
        }

        return $level;
    }

    public function canManageRole(User $actor, RoleCode $role): bool
    {
        return $this->maxLevel($actor) >= $role->level();
    }

    public function canManageUser(User $actor, User $target): bool
    {
        return $this->maxLevel($actor) >= $this->maxLevel($target);
    }
}
