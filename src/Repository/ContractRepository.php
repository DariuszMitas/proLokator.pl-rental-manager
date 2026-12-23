<?php

namespace App\Repository;

use App\Entity\Contract;
use App\Entity\Unit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Contract> */
class ContractRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contract::class);
    }

    public function findCurrentForUnit(Unit $unit): ?Contract
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.unit = :unit')
            ->andWhere('c.status = :status')
            ->setParameter('unit', $unit)
            ->setParameter('status', Contract::STATUS_ACTIVE)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
