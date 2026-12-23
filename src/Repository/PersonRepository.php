<?php

namespace App\Repository;

use App\Entity\Person;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Person> */
class PersonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Person::class);
    }

    /** @return Person[] */
    public function findActive(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.archivedAt IS NULL')
            ->orderBy('p.lastName', 'ASC')
            ->addOrderBy('p.firstName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return Person[] */
    public function findArchived(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.archivedAt IS NOT NULL')
            ->orderBy('p.lastName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByDisplayName(string $firstName, string $lastName): ?Person
    {
        return $this->findOneBy(['firstName' => $firstName, 'lastName' => $lastName]);
    }
}
