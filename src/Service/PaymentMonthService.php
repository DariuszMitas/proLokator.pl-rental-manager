<?php

namespace App\Service;

use App\Entity\Contract;
use App\Entity\PaymentMonth;
use App\Entity\Unit;
use App\Repository\ContractRepository;
use App\Repository\PaymentMonthRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

final class PaymentMonthService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PaymentMonthRepository $months,
        private readonly ContractRepository $contracts,
        private readonly ClockInterface $clock,
    ) {
    }

    public function mark(Contract $contract, int $year, int $month, ?string $amount = null, ?\DateTimeImmutable $paidAt = null): PaymentMonth
    {
        $row = $this->months->findOneFor($contract, $year, $month);
        if (!$row) {
            $row = new PaymentMonth();
            $row->setContract($contract);
            $row->setYear($year);
            $row->setMonth($month);
            $this->em->persist($row);
        }
        $row->setPaidAt($paidAt ?? $this->clock->now()->setTime(0, 0));
        $row->setAmount($amount ?? $contract->expectedMonthly());
        $this->em->flush();

        return $row;
    }

    public function unmark(Contract $contract, int $year, int $month): void
    {
        $row = $this->months->findOneFor($contract, $year, $month);
        if ($row) {
            $this->em->remove($row);
            $this->em->flush();
        }
    }

    public function toggleCurrent(Unit $unit): PaymentMonth|false
    {
        $contract = $this->contracts->findCurrentForUnit($unit);
        if (!$contract) {
            throw new \RuntimeException('No active contract exists for this unit.');
        }

        $now = $this->clock->now();
        $year = (int) $now->format('Y');
        $month = (int) $now->format('n');
        $existing = $this->months->findOneFor($contract, $year, $month);
        if ($existing) {
            $this->unmark($contract, $year, $month);

            return false;
        }

        return $this->mark($contract, $year, $month);
    }
}
