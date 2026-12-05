<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Security;

use App\Identity\Domain\Entity\Role;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\RoleCode;
use App\Identity\Infrastructure\Security\UserProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

final class UserProviderTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private UserPasswordHasherInterface $passwordHasher;
    private UserProvider $userProvider;

    protected function setUp(): void
    {
        self::bootKernel();

        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $passwordHasher = $container->get(UserPasswordHasherInterface::class);
        $userProvider = $container->get(UserProvider::class);

        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        self::assertInstanceOf(UserPasswordHasherInterface::class, $passwordHasher);
        self::assertInstanceOf(UserProvider::class, $userProvider);

        $this->entityManager = $entityManager;
        $this->passwordHasher = $passwordHasher;
        $this->userProvider = $userProvider;
    }

    public function test_deleted_user_is_not_found_by_identifier(): void
    {
        $user = $this->createUser(RoleCode::USER);
        $user->markDeleted();
        $this->entityManager->flush();

        $this->expectException(UserNotFoundException::class);

        $this->userProvider->loadUserByIdentifier($user->getEmail());
    }

    public function test_blocked_user_is_found_for_user_checker(): void
    {
        $user = $this->createUser(RoleCode::USER);
        $user->block();
        $this->entityManager->flush();

        $loaded = $this->userProvider->loadUserByIdentifier($user->getEmail());

        self::assertSame($user->getId(), $loaded->getId());
        self::assertFalse($loaded->isActive());
    }

    public function test_active_user_is_found_by_identifier(): void
    {
        $user = $this->createUser(RoleCode::USER);

        $loaded = $this->userProvider->loadUserByIdentifier(mb_strtoupper($user->getEmail()));

        self::assertSame($user->getId(), $loaded->getId());
    }

    public function test_deleted_user_does_not_reserve_email(): void
    {
        $email = \sprintf('reuse_%s@example.com', bin2hex(random_bytes(4)));

        $deleted = $this->createUser(RoleCode::USER, $email);
        $deleted->markDeleted();
        $this->entityManager->flush();

        $replacement = $this->createUser(RoleCode::USER, $email);

        self::assertNotNull($replacement->getId());
        self::assertNotSame($deleted->getId(), $replacement->getId());
    }

    private function createUser(RoleCode $roleCode, ?string $email = null): User
    {
        $role = $this->entityManager->getRepository(Role::class)->findOneBy(['code' => $roleCode->value]);
        self::assertInstanceOf(Role::class, $role);

        $email ??= \sprintf('provider_%s@example.com', bin2hex(random_bytes(4)));

        $user = new User($email, '');
        $user->setPassword($this->passwordHasher->hashPassword($user, 'secret-password'));
        $user->addRole($role);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
