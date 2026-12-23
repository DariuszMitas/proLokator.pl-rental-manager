<?php

namespace App\Service;

use App\Entity\Contract;
use App\Entity\Person;
use App\Entity\Unit;
use App\Repository\ContractRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

final class ContractService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ContractRepository $contracts,
        private readonly ClockInterface $clock,
    ) {
    }

    public function createActive(
        Unit $unit,
        ?Person $tenant,
        ?Person $tenant2,
        ?\DateTimeImmutable $start,
        ?\DateTimeImmutable $end,
        ?string $rent,
        ?string $media,
        int $dueDay,
        ?string $deposit = null,
        ?\DateTimeImmutable $depositPaidAt = null,
    ): Contract {
        if ($this->contracts->findCurrentForUnit($unit)) {
            throw new \RuntimeException('This unit already has an active contract. End it or amend it first.');
        }
        $this->assertDueDay($dueDay);

        $contract = new Contract();
        $contract->setUnit($unit);
        $contract->setTenant($tenant);
        $contract->setTenant2($tenant2);
        $contract->setStartDate($start);
        $contract->setEndDate($end);
        $contract->setRentAmount($rent);
        $contract->setMediaAdvance($media);
        $contract->setDueDay($dueDay);
        $contract->setDepositAmount($deposit);
        $contract->setDepositPaidAt($depositPaidAt);
        $contract->setStatus(Contract::STATUS_ACTIVE);

        $this->em->persist($contract);
        $this->em->flush();

        return $contract;
    }

    public function amend(Contract $contract): void
    {
        $this->assertDueDay($contract->getDueDay());
        $this->em->flush();
    }

    public function end(Contract $contract): void
    {
        $contract->setStatus(Contract::STATUS_ENDED);
        if (!$contract->getEndDate()) {
            $contract->setEndDate($this->clock->now()->setTime(0, 0));
        }
        $this->em->flush();
    }

    public function assertDueDay(int $dueDay): void
    {
        if ($dueDay < 1 || $dueDay > 28) {
            throw new \InvalidArgumentException('Due day must be between 1 and 28.');
        }
    }
}
