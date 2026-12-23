<?php

namespace App\Service;

use App\Entity\Contract;
use App\Entity\Person;
use App\Entity\Unit;
use Symfony\Component\Clock\ClockInterface;

final class ContextBuilder
{
    public function __construct(private readonly ClockInterface $clock)
    {
    }

    /** @return array<string, string> */
    public function forDocument(Unit $unit, ?Contract $contract, string $type = 'UMOWA'): array
    {
        $today = $this->clock->now();
        $values = [
            'today' => $today->format('Y-m-d'),
            'document_type' => $type,
            'document_issued_on' => $today->format('Y-m-d'),
            'unit_code' => $unit->getCode(),
            'unit_name' => $unit->getName(),
            'unit_address' => (string) $unit->getAddress(),
            'unit_city' => (string) $unit->getCity(),
            'unit_type' => $unit->getTypeLabel(),
            'contract_start' => $this->d($contract?->getStartDate()),
            'contract_end' => $this->d($contract?->getEndDate()),
            'contract_rent' => $this->money($contract?->getRentAmount()),
            'contract_media' => $this->money($contract?->getMediaAdvance()),
            'contract_due_day' => $contract ? (string) $contract->getDueDay() : '',
            'contract_deposit' => $this->money($contract?->getDepositAmount()),
            'contract_monthly' => $contract ? $this->money($contract->expectedMonthly()) : '',
        ];

        foreach (['owner' => $unit->getOwner(), 'proxy' => $unit->getProxy(), 'tenant' => $contract?->getTenant(), 'tenant2' => $contract?->getTenant2()] as $prefix => $person) {
            $values += $this->personValues($prefix, $person);
        }

        return $values;
    }

    /**
     * @return list<array{id: string, title: string, items: list<array{key: string, label: string}>}>
     */
    public function placeholderCatalog(): array
    {
        $personItems = static function (string $prefix): array {
            $fields = [
                'name' => 'Full name',
                'first_name' => 'First name',
                'last_name' => 'Last name',
                'id_document' => 'Identity document',
                'pesel' => 'PESEL',
                'address' => 'Address',
                'email' => 'Email',
                'phone' => 'Phone',
            ];
            $items = [];
            foreach ($fields as $suffix => $label) {
                $items[] = ['key' => $prefix.'_'.$suffix, 'label' => $label];
            }

            return $items;
        };

        return [
            ['id' => 'owner', 'title' => 'Owner', 'items' => $personItems('owner')],
            ['id' => 'proxy', 'title' => 'Proxy', 'items' => $personItems('proxy')],
            ['id' => 'tenant', 'title' => 'Tenant', 'items' => $personItems('tenant')],
            ['id' => 'tenant2', 'title' => 'Second tenant', 'items' => $personItems('tenant2')],
            ['id' => 'unit', 'title' => 'Unit', 'items' => [
                ['key' => 'unit_code', 'label' => 'Unit code'],
                ['key' => 'unit_name', 'label' => 'Unit name'],
                ['key' => 'unit_address', 'label' => 'Address'],
                ['key' => 'unit_city', 'label' => 'City'],
                ['key' => 'unit_type', 'label' => 'Unit type'],
            ]],
            ['id' => 'contract', 'title' => 'Contract', 'items' => [
                ['key' => 'contract_start', 'label' => 'Start date'],
                ['key' => 'contract_end', 'label' => 'End date'],
                ['key' => 'contract_rent', 'label' => 'Rent'],
                ['key' => 'contract_media', 'label' => 'Media advance'],
                ['key' => 'contract_due_day', 'label' => 'Due day'],
                ['key' => 'contract_deposit', 'label' => 'Deposit'],
                ['key' => 'contract_monthly', 'label' => 'Monthly total'],
            ]],
        ];
    }

    /** @return array<string, string> */
    private function personValues(string $prefix, ?Person $person): array
    {
        return [
            $prefix.'_name' => $person?->getDisplayName() ?? '',
            $prefix.'_first_name' => $person?->getFirstName() ?? '',
            $prefix.'_last_name' => $person?->getLastName() ?? '',
            $prefix.'_id_document' => (string) $person?->getIdDocument(),
            $prefix.'_pesel' => (string) $person?->getPesel(),
            $prefix.'_address' => (string) $person?->getAddress(),
            $prefix.'_email' => (string) $person?->getEmail(),
            $prefix.'_phone' => (string) $person?->getPhone(),
        ];
    }

    private function d(?\DateTimeInterface $date): string
    {
        return $date?->format('Y-m-d') ?? '';
    }

    private function money(?string $amount): string
    {
        if ($amount === null || $amount === '') {
            return '';
        }

        return number_format((float) $amount, 2, '.', '');
    }
}
