<?php

declare(strict_types=1);

namespace App\Identity\Application\Service;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;

final readonly class SoftDeleteUser
{
    public function __construct(private UserRepositoryInterface $users)
    {
    }

    public function __invoke(User $user): void
    {
        $user->markDeleted();

        $this->users->save($user, true);
    }
}
