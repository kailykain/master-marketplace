<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @implements UserProviderInterface<User>
 */
final readonly class UserProvider implements UserProviderInterface
{
    public function __construct(private UserRepositoryInterface $users)
    {
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(\sprintf('Неподдерживаемый класс пользователя "%s".', $user::class));
        }

        $id = $user->getId();

        if (null === $id) {
            throw new UserNotFoundException('Пользователь ещё не сохранён.');
        }

        $refreshed = $this->users->findById($id);

        if (null === $refreshed || !$refreshed->isActive()) {
            throw new UserNotFoundException('Пользователь не найден или недоступен.');
        }

        return $refreshed;
    }

    public function supportsClass(string $class): bool
    {
        return User::class === $class || is_subclass_of($class, User::class);
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $user = $this->users->findOneByEmail($identifier);

        if (null === $user) {
            throw new UserNotFoundException(\sprintf('Пользователь с email "%s" не найден.', $identifier));
        }

        return $user;
    }
}
