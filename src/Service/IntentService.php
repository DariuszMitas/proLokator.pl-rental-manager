<?php

namespace App\Service;

use App\Entity\Contract;
use App\Entity\DemoIntent;
use App\Entity\Unit;
use App\Repository\ContractRepository;
use App\Repository\UnitRepository;
use Doctrine\ORM\EntityManagerInterface;

final class IntentService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UnitRepository $units,
        private readonly ContractRepository $contracts,
        private readonly ContractService $contractService,
        private readonly PaymentMonthService $payments,
        private readonly DocumentGenerator $generator,
    ) {
    }

    /** @param array<string, mixed> $payload */
    public function create(string $action, array $payload): DemoIntent
    {
        $draft = match ($action) {
            'create_contract' => $this->draftCreateContract($payload),
            'amend_contract', 'create_amendment' => $this->draftAmend($payload),
            'mark_payment_month' => $this->draftPayment($payload),
            default => throw new \InvalidArgumentException('Unknown action: '.$action),
        };

        $intent = new DemoIntent();
        $intent->setAction($action === 'create_amendment' ? 'amend_contract' : $action);
        $intent->setPayload($payload);
        $intent->setDraft($draft);
        $this->em->persist($intent);
        $this->em->flush();

        return $intent;
    }

    /** @return array<string, mixed> */
    public function confirm(DemoIntent $intent): array
    {
        if ($intent->isConfirmed()) {
            throw new \RuntimeException('Intent already confirmed.');
        }
        $draft = $intent->getDraft();
        if (!empty($draft['error'])) {
            throw new \RuntimeException((string) $draft['error']);
        }

        $result = match ($intent->getAction()) {
            'create_contract' => $this->confirmCreateContract($intent),
            'amend_contract' => $this->confirmAmend($intent),
            'mark_payment_month' => $this->confirmPayment($intent),
            default => throw new \RuntimeException('Unknown action.'),
        };

        $intent->setConfirmedAt(new \DateTimeImmutable());
        $this->em->flush();

        return $result;
    }

    /** @param array<string, mixed> $payload */
    private function draftCreateContract(array $payload): array
    {
        $unit = $this->unitFrom($payload);
        if (!$unit) {
            return ['error' => 'unit_id is required'];
        }
        if ($this->contracts->findCurrentForUnit($unit)) {
            return ['error' => 'This unit already has an active contract.'];
        }
        $dueDay = (int) ($payload['due_day'] ?? 10);
        if ($dueDay < 1 || $dueDay > 28) {
            return ['error' => 'Due day must be between 1 and 28.'];
        }

        return ['unit' => $unit->getName(), 'due_day' => $dueDay, 'rent' => $payload['rent'] ?? null];
    }

    /** @param array<string, mixed> $payload */
    private function draftAmend(array $payload): array
    {
        $unit = $this->unitFrom($payload);
        if (!$unit) {
            return ['error' => 'unit_id is required'];
        }
        $contract = $this->contracts->findCurrentForUnit($unit);
        if (!$contract) {
            return ['error' => 'An active contract is required.'];
        }

        return [
            'unit' => $unit->getName(),
            'current_end' => $contract->getEndDate()?->format('Y-m-d'),
            'proposed_end' => $payload['end_date'] ?? $contract->getEndDate()?->format('Y-m-d'),
        ];
    }

    /** @param array<string, mixed> $payload */
    private function draftPayment(array $payload): array
    {
        $unit = $this->unitFrom($payload);
        if (!$unit || !$this->contracts->findCurrentForUnit($unit)) {
            return ['error' => 'An active contract is required.'];
        }

        return ['unit' => $unit->getName(), 'year' => $payload['year'] ?? null, 'month' => $payload['month'] ?? null];
    }

    /** @return array<string, mixed> */
    private function confirmCreateContract(DemoIntent $intent): array
    {
        $payload = $intent->getPayload();
        $unit = $this->unitFrom($payload);
        if (!$unit) {
            throw new \RuntimeException('unit_id is required');
        }
        $contract = $this->contractService->createActive(
            $unit,
            null,
            null,
            isset($payload['start_date']) ? new \DateTimeImmutable((string) $payload['start_date']) : null,
            isset($payload['end_date']) ? new \DateTimeImmutable((string) $payload['end_date']) : null,
            isset($payload['rent']) ? (string) $payload['rent'] : null,
            isset($payload['media']) ? (string) $payload['media'] : null,
            (int) ($payload['due_day'] ?? 10),
        );

        return ['ok' => true, 'contract_id' => $contract->getId()];
    }

    /** @return array<string, mixed> */
    private function confirmAmend(DemoIntent $intent): array
    {
        $payload = $intent->getPayload();
        $unit = $this->unitFrom($payload);
        $contract = $unit ? $this->contracts->findCurrentForUnit($unit) : null;
        if (!$unit || !$contract) {
            throw new \RuntimeException('An active contract is required.');
        }
        if (!empty($payload['end_date'])) {
            $contract->setEndDate(new \DateTimeImmutable((string) $payload['end_date']));
        }
        if (isset($payload['rent'])) {
            $contract->setRentAmount((string) $payload['rent']);
        }
        $this->contractService->amend($contract);
        $document = $this->generator->generate($unit, $contract, 'ANEKS');

        return ['ok' => true, 'document_id' => $document->getId()];
    }

    /** @return array<string, mixed> */
    private function confirmPayment(DemoIntent $intent): array
    {
        $payload = $intent->getPayload();
        $unit = $this->unitFrom($payload);
        $contract = $unit ? $this->contracts->findCurrentForUnit($unit) : null;
        if (!$contract) {
            throw new \RuntimeException('An active contract is required.');
        }
        $row = $this->payments->mark($contract, (int) $payload['year'], (int) $payload['month']);

        return ['ok' => true, 'payment_month_id' => $row->getId()];
    }

    /** @param array<string, mixed> $payload */
    private function unitFrom(array $payload): ?Unit
    {
        $id = (int) ($payload['unit_id'] ?? 0);

        return $id > 0 ? $this->units->find($id) : null;
    }
}
