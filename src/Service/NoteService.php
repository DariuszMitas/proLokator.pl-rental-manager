<?php

namespace App\Service;

use App\Entity\Contract;
use App\Entity\Document;
use App\Entity\Note;
use App\Entity\Person;
use App\Entity\Unit;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class NoteService
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function add(
        User $author,
        string $body,
        ?Person $person = null,
        ?Unit $unit = null,
        ?Contract $contract = null,
        ?Document $document = null,
    ): Note {
        $body = trim($body);
        if ($body === '') {
            throw new \InvalidArgumentException('Note body cannot be empty.');
        }

        $targets = array_filter([$person, $unit, $contract, $document], static fn ($target) => $target !== null);
        if (count($targets) !== 1) {
            throw new \InvalidArgumentException('A note must belong to exactly one record.');
        }

        $note = new Note();
        $note->setAuthor($author);
        $note->setBody($body);
        $note->setPerson($person);
        $note->setUnit($unit);
        $note->setContract($contract);
        $note->setDocument($document);
        $this->em->persist($note);
        $this->em->flush();

        return $note;
    }
}
