<?php

namespace App\Repository;

use App\Entity\Contract;
use App\Entity\PaymentMonth;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PaymentMonth> */
class PaymentMonthRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PaymentMonth::class);
    }

    public function findOneFor(Contract $contract, int $year, int $month): ?PaymentMonth
    {
        return $this->findOneBy([
            'contract' => $contract,
            'year' => $year,
            'month' => $month,
        ]);
    }

    /** @return array<int, PaymentMonth> */
    public function mapForYear(Contract $contract, int $year): array
    {
        $rows = $this->findBy(['contract' => $contract, 'year' => $year], ['month' => 'ASC']);
        $map = [];
        foreach ($rows as $row) {
            $map[$row->getMonth()] = $row;
        }

        return $map;
    }

    /** @return PaymentMonth[] */
    public function findForContract(Contract $contract): array
    {
        return $this->findBy(['contract' => $contract], ['year' => 'ASC', 'month' => 'ASC']);
    }
}
