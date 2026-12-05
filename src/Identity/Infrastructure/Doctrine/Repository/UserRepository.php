<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Doctrine\Repository;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\UserStatus;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * @extends ServiceEntityRepository<User>
 */
#[AsAlias(UserRepositoryInterface::class)]
final class UserRepository extends ServiceEntityRepository implements UserRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function findById(int $id): ?User
    {
        $user = $this->find($id);

        return $user instanceof User ? $user : null;
    }

    public function findOneByEmail(string $email): ?User
    {
        $user = $this->createQueryBuilder('u')
            ->andWhere('u.email = :email')
            ->andWhere('u.status != :deleted')
            ->setParameter('email', mb_strtolower(trim($email)))
            ->setParameter('deleted', UserStatus::DELETED->value)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $user instanceof User ? $user : null;
    }

    public function save(User $user, bool $flush = false): void
    {
        $this->getEntityManager()->persist($user);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
