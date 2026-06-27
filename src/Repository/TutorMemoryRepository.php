<?php

namespace App\Repository;

use App\Entity\TutorMemory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TutorMemory>
 */
class TutorMemoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TutorMemory::class);
    }

    public function findOneByUserId(string $userId): ?TutorMemory
    {
        return $this->findOneBy(['userId' => $userId]);
    }

    public function findOneByUserIdForUpdate(string $userId): ?TutorMemory
    {
        return $this->createQueryBuilder('memory')
            ->andWhere('memory.userId = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult();
    }
}
