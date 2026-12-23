<?php

namespace App\Repository;

use App\Entity\DocumentTemplate;
use App\Entity\Unit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<DocumentTemplate> */
class DocumentTemplateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DocumentTemplate::class);
    }

    public function findBest(string $type, ?Unit $unit): ?DocumentTemplate
    {
        $type = strtoupper($type);
        if ($unit) {
            $local = $this->findOneBy(['type' => $type, 'unit' => $unit], ['id' => 'DESC']);
            if ($local) {
                return $local;
            }
        }

        return $this->createQueryBuilder('t')
            ->andWhere('t.type = :type')
            ->andWhere('t.unit IS NULL')
            ->setParameter('type', $type)
            ->orderBy('t.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
