<?php

declare(strict_types=1);

namespace App\Identity\Domain\Repository;

use App\Identity\Domain\Entity\User;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    /**
     * Ищет пользователя по email, исключая удалённые учётные записи.
     * Заблокированные пользователи возвращаются, чтобы UserChecker мог их отклонить.
     */
    public function findOneByEmail(string $email): ?User;

    public function save(User $user, bool $flush = false): void;
}
