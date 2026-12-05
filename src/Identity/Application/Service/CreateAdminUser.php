<?php

declare(strict_types=1);

namespace App\Identity\Application\Service;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\RoleCode;
use App\Identity\Domain\Repository\RoleRepositoryInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class CreateAdminUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private RoleRepositoryInterface $roles,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function __invoke(string $email, string $plainPassword): User
    {
        $email = mb_strtolower(trim($email));

        if ('' === $email) {
            throw new \InvalidArgumentException('Email не может быть пустым.');
        }

        if (mb_strlen($plainPassword) < 8) {
            throw new \InvalidArgumentException('Пароль должен содержать не менее 8 символов.');
        }

        if (null !== $this->users->findOneByEmail($email)) {
            throw new \DomainException(\sprintf('Пользователь с email "%s" уже существует.', $email));
        }

        $adminRole = $this->roles->findOneByCode(RoleCode::ADMIN->value);

        if (null === $adminRole) {
            throw new \RuntimeException('Роль ROLE_ADMIN не найдена. Сначала выполните миграции.');
        }

        $user = new User($email, '');
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->addRole($adminRole);

        $this->users->save($user, true);

        return $user;
    }
}
