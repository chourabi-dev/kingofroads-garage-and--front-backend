<?php

namespace App\Repository;

use App\Entity\Bike;
use App\Entity\WorkLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WorkLog>
 */
class WorkLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WorkLog::class);
    }

    /** Entries of a bike that are not on any invoice yet, oldest first (the order the work was done). */
    public function pendingQueryBuilder(Bike $bike): QueryBuilder
    {
        return $this->createQueryBuilder('w')
            ->andWhere('w.bike = :bike')
            ->andWhere('w.maintenance IS NULL')
            ->setParameter('bike', $bike)
            ->orderBy('w.performedAt', 'ASC')
            ->addOrderBy('w.id', 'ASC');
    }

    /** @return WorkLog[] */
    public function findPending(Bike $bike): array
    {
        return $this->pendingQueryBuilder($bike)->getQuery()->getResult();
    }

    /** @return WorkLog[] Entries already put on an invoice, newest first. */
    public function findInvoiced(Bike $bike): array
    {
        return $this->createQueryBuilder('w')
            ->addSelect('m')
            ->innerJoin('w.maintenance', 'm')
            ->andWhere('w.bike = :bike')
            ->setParameter('bike', $bike)
            ->orderBy('w.performedAt', 'DESC')
            ->addOrderBy('w.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
