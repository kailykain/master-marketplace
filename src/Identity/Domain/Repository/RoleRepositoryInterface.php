<?php

declare(strict_types=1);

namespace App\Identity\Domain\Repository;

use App\Identity\Domain\Entity\Role;

interface RoleRepositoryInterface
{
    public function findOneByCode(string $code): ?Role;

    /**
     * @return list<Role>
     */
    public function findAllRoles(): array;

    public function save(Role $role, bool $flush = false): void;
}
