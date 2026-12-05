<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Doctrine\Repository;

use App\Identity\Domain\Entity\Role;
use App\Identity\Domain\Repository\RoleRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * @extends ServiceEntityRepository<Role>
 */
#[AsAlias(RoleRepositoryInterface::class)]
final class RoleRepository extends ServiceEntityRepository implements RoleRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Role::class);
    }

    public function findOneByCode(string $code): ?Role
    {
        $role = $this->findOneBy(['code' => $code]);

        return $role instanceof Role ? $role : null;
    }

    /**
     * @return list<Role>
     */
    public function findAllRoles(): array
    {
        /** @var list<Role> $roles */
        $roles = $this->findBy([], ['id' => 'ASC']);

        return $roles;
    }

    public function save(Role $role, bool $flush = false): void
    {
        $this->getEntityManager()->persist($role);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
