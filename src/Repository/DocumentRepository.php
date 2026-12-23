<?php

namespace App\Repository;

use App\Entity\Document;
use App\Entity\Unit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Document> */
class DocumentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Document::class);
    }

    /** @return Document[] */
    public function findForUnit(Unit $unit): array
    {
        return $this->findBy(['unit' => $unit], ['uploadedAt' => 'DESC']);
    }
}
