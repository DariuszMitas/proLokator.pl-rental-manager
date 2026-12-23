<?php

namespace App\Service;

use App\Entity\Contract;
use App\Entity\Person;
use App\Entity\Unit;
use App\Entity\User;
use App\Repository\ContractRepository;
use App\Repository\UnitRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

final class ArchiveService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ContractRepository $contracts,
        private readonly UnitRepository $units,
        private readonly UserRepository $users,
        private readonly ClockInterface $clock,
    ) {
    }

    public function canArchiveUnit(Unit $unit): ?string
    {
        if ($unit->isArchived()) {
            return 'This unit is already archived.';
        }
        if ($this->contracts->findCurrentForUnit($unit)) {
            return 'End the active contract before archiving this unit.';
        }

        return null;
    }

    public function archiveUnit(Unit $unit): void
    {
        $block = $this->canArchiveUnit($unit);
        if ($block) {
            throw new \RuntimeException($block);
        }
        $unit->setArchivedAt($this->clock->now());
        $this->em->flush();
    }

    public function restoreUnit(Unit $unit): void
    {
        $unit->setArchivedAt(null);
        $this->em->flush();
    }

    public function canArchivePerson(Person $person): ?string
    {
        if ($person->isArchived()) {
            return 'This person is already archived.';
        }

        $asTenant = $this->em->createQueryBuilder()
            ->select('c')
            ->from(Contract::class, 'c')
            ->innerJoin('c.unit', 'u')
            ->andWhere('c.status = :status')
            ->andWhere('c.tenant = :person OR c.tenant2 = :person')
            ->andWhere('u.archivedAt IS NULL')
            ->setParameter('status', Contract::STATUS_ACTIVE)
            ->setParameter('person', $person)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        if ($asTenant) {
            return 'This person is a tenant on an active contract.';
        }

        $asOwner = $this->units->createQueryBuilder('u')
            ->andWhere('u.archivedAt IS NULL')
            ->andWhere('u.owner = :person OR u.proxy = :person')
            ->setParameter('person', $person)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        if ($asOwner) {
            return 'This person owns an active unit.';
        }

        return null;
    }

    public function archivePerson(Person $person): void
    {
        $block = $this->canArchivePerson($person);
        if ($block) {
            throw new \RuntimeException($block);
        }
        $person->setArchivedAt($this->clock->now());
        $this->em->flush();
    }

    public function restorePerson(Person $person): void
    {
        $person->setArchivedAt(null);
        $this->em->flush();
    }

    public function canDisableAdmin(User $user): ?string
    {
        if (!$user->isEnabled()) {
            return 'This account is already disabled.';
        }
        if ($this->users->countEnabledAdmins($user) < 1) {
            return 'The last enabled administrator cannot be disabled.';
        }

        return null;
    }

    public function setAdminEnabled(User $user, bool $enabled): void
    {
        if (!$enabled) {
            $block = $this->canDisableAdmin($user);
            if ($block) {
                throw new \RuntimeException($block);
            }
        }
        $user->setEnabled($enabled);
        $this->em->flush();
    }
}
