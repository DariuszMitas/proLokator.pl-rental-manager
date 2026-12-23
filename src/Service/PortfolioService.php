<?php

namespace App\Service;

use App\Entity\Unit;
use App\Repository\PaymentMonthRepository;
use Symfony\Component\Clock\ClockInterface;

final class PortfolioService
{
    public function __construct(
        private readonly PaymentMonthRepository $months,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @param Unit[] $units
     * @return array{free: int, ending: int, unpaid: int, rows: list<array<string, mixed>>}
     */
    public function summarize(array $units): array
    {
        $today = $this->clock->now()->setTime(0, 0);
        $limit = $today->modify('+30 days');
        $year = (int) $today->format('Y');
        $month = (int) $today->format('n');

        $free = 0;
        $ending = 0;
        $unpaid = 0;
        $rows = [];

        foreach ($units as $unit) {
            $contract = $unit->getCurrentContract();
            $paid = false;
            if ($contract) {
                $paid = $this->months->findOneFor($contract, $year, $month) !== null;
            }

            $endSoon = false;
            if ($contract?->getEndDate() && $contract->getEndDate() <= $limit) {
                $endSoon = true;
                ++$ending;
            }
            if (!$contract) {
                ++$free;
            } elseif (!$paid) {
                ++$unpaid;
            }

            $rows[] = [
                'unit' => $unit,
                'contract' => $contract,
                'paid' => $paid,
                'endSoon' => $endSoon,
            ];
        }

        return compact('free', 'ending', 'unpaid', 'rows');
    }
}
