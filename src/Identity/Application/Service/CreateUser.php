<?php

declare(strict_types=1);

namespace App\Identity\Application\Service;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\RoleCode;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class CreateUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private ManageableRoles $manageableRoles,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function __invoke(User $user, RoleCode $role): User
    {
        $email = $user->getEmail();

        if ('' === trim($email)) {
            throw new \InvalidArgumentException('Email не может быть пустым.');
        }

        $plainPassword = $user->getPlainPassword();

        if (null === $plainPassword || mb_strlen($plainPassword) < 8) {
            throw new \InvalidArgumentException('Пароль должен содержать не менее 8 символов.');
        }

        if (null !== $this->users->findOneByEmail($email)) {
            throw new \DomainException(\sprintf('Пользователь с email "%s" уже существует.', $email));
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->addRole($this->manageableRoles->resolveRole($role));
        $user->setPlainPassword(null);

        $this->users->save($user, true);

        return $user;
    }
}
