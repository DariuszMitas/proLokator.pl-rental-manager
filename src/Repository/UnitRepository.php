<?php

namespace App\Repository;

use App\Entity\Unit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Unit> */
class UnitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Unit::class);
    }

    /** @return Unit[] */
    public function findActive(): array
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.owner', 'o')->addSelect('o')
            ->leftJoin('u.contracts', 'c')->addSelect('c')
            ->leftJoin('c.tenant', 't')->addSelect('t')
            ->andWhere('u.archivedAt IS NULL')
            ->orderBy('u.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return Unit[] */
    public function findArchived(): array
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.owner', 'o')->addSelect('o')
            ->andWhere('u.archivedAt IS NOT NULL')
            ->orderBy('u.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByName(string $name): ?Unit
    {
        return $this->findOneBy(['name' => $name]);
    }
}
