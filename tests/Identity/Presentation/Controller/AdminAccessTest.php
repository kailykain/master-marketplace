<?php

declare(strict_types=1);

namespace App\Tests\Identity\Presentation\Controller;

use App\Identity\Domain\Entity\Role;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\RoleCode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminAccessTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private UserPasswordHasherInterface $passwordHasher;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $passwordHasher = $container->get(UserPasswordHasherInterface::class);

        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        self::assertInstanceOf(UserPasswordHasherInterface::class, $passwordHasher);

        $this->entityManager = $entityManager;
        $this->passwordHasher = $passwordHasher;
    }

    public function test_anonymous_is_redirected_to_login(): void
    {
        $this->client->request('GET', '/admin');

        self::assertResponseRedirects('/login');
    }

    public function test_admin_can_open_dashboard(): void
    {
        $admin = $this->createUser(RoleCode::ADMIN);
        $this->client->loginUser($admin);

        $this->client->request('GET', '/admin');

        self::assertResponseIsSuccessful();
    }

    public function test_regular_user_is_forbidden(): void
    {
        $user = $this->createUser(RoleCode::USER);
        $this->client->loginUser($user);

        $this->client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    public function test_admin_can_login_with_form(): void
    {
        $admin = $this->createUser(RoleCode::ADMIN, 'secret-password');

        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Войти', [
            '_username' => $admin->getEmail(),
            '_password' => 'secret-password',
        ]);

        self::assertResponseRedirects('/admin');

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    private function createUser(RoleCode $roleCode, string $password = 'secret-password'): User
    {
        $role = $this->entityManager->getRepository(Role::class)->findOneBy(['code' => $roleCode->value]);
        self::assertInstanceOf(Role::class, $role);

        $email = \sprintf('%s_%s@example.com', mb_strtolower($roleCode->name), bin2hex(random_bytes(4)));

        $user = new User($email, '');
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $user->addRole($role);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
