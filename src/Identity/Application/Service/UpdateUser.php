<?php

declare(strict_types=1);

namespace App\Identity\Application\Service;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class UpdateUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function __invoke(User $user): User
    {
        $plainPassword = $user->getPlainPassword();

        if (null !== $plainPassword && '' !== $plainPassword) {
            if (mb_strlen($plainPassword) < 8) {
                throw new \InvalidArgumentException('Пароль должен содержать не менее 8 символов.');
            }

            $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        }

        $user->setPlainPassword(null);
        $this->users->save($user, true);

        return $user;
    }
}
