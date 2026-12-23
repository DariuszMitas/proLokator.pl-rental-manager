<?php

namespace App\Repository;

use App\Entity\Document;
use App\Entity\Note;
use App\Entity\Person;
use App\Entity\Unit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Note> */
class NoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Note::class);
    }

    /** @return Note[] */
    public function findForPerson(Person $person): array
    {
        return $this->findBy(['person' => $person], ['createdAt' => 'DESC']);
    }

    /** @return Note[] */
    public function findForUnit(Unit $unit): array
    {
        return $this->findBy(['unit' => $unit], ['createdAt' => 'DESC']);
    }

    /** @return Note[] */
    public function findForDocument(Document $document): array
    {
        return $this->findBy(['document' => $document], ['createdAt' => 'DESC']);
    }
}
