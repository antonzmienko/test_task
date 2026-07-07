<?php

namespace App\Repository;

use App\Entity\Good;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Good>
 */
class GoodRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Good::class);
    }

    /**
     * @param int[] $ids
     *
     * @return Good[]
     */
    public function getByIds(array $ids): array
    {
        sort($ids);

        $qb = $this->createQueryBuilder('g');

        $qb->andWhere('g.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('g.id', 'ASC');

        return $qb->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getResult();
    }
}
