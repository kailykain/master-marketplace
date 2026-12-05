<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Console;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\RoleCode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CreateAdminCommandTest extends KernelTestCase
{
    public function test_command_creates_admin_with_hashed_password(): void
    {
        $kernel = self::bootKernel();
        $container = static::getContainer();

        $application = new Application($kernel);
        $commandTester = new CommandTester($application->find('app:identity:create-admin'));

        $email = \sprintf('command_admin_%s@example.com', bin2hex(random_bytes(4)));

        $exitCode = $commandTester->execute(
            ['email' => $email, 'password' => 'secret-password'],
            ['interactive' => false],
        );

        self::assertSame(Command::SUCCESS, $exitCode);

        $entityManager = $container->get(EntityManagerInterface::class);
        $passwordHasher = $container->get(UserPasswordHasherInterface::class);

        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        self::assertInstanceOf(UserPasswordHasherInterface::class, $passwordHasher);

        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

        self::assertInstanceOf(User::class, $user);
        self::assertTrue($user->hasRole(RoleCode::ADMIN->value));
        self::assertTrue($passwordHasher->isPasswordValid($user, 'secret-password'));
    }

    public function test_command_rejects_existing_email(): void
    {
        $kernel = self::bootKernel();
        $application = new Application($kernel);
        $commandTester = new CommandTester($application->find('app:identity:create-admin'));

        $email = \sprintf('command_duplicate_%s@example.com', bin2hex(random_bytes(4)));

        $firstExitCode = $commandTester->execute(
            ['email' => $email, 'password' => 'secret-password'],
            ['interactive' => false],
        );

        $secondExitCode = $commandTester->execute(
            ['email' => $email, 'password' => 'secret-password'],
            ['interactive' => false],
        );

        self::assertSame(Command::SUCCESS, $firstExitCode);
        self::assertSame(Command::FAILURE, $secondExitCode);
    }
}
