<?php

namespace App\Controller\Api;

use App\Entity\Contract;
use App\Entity\DemoIntent;
use App\Entity\Document;
use App\Entity\Person;
use App\Entity\Unit;
use App\Repository\ContractRepository;
use App\Repository\DemoIntentRepository;
use App\Repository\DocumentRepository;
use App\Repository\PaymentMonthRepository;
use App\Repository\UnitRepository;
use App\Service\IntentService;
use App\Service\PaymentMonthService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/v1')]
#[IsGranted('ROLE_API')]
final class DemoApiController extends AbstractController
{
    public function __construct(
        private readonly UnitRepository $units,
        private readonly ContractRepository $contracts,
        private readonly DocumentRepository $documents,
        private readonly PaymentMonthRepository $months,
        private readonly DemoIntentRepository $intents,
        private readonly IntentService $intentService,
        private readonly PaymentMonthService $payments,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('/units', name: 'api_units', methods: ['GET'])]
    public function units(): JsonResponse
    {
        return $this->json([
            'items' => array_map(fn (Unit $unit) => $this->serializeUnit($unit), $this->units->findActive()),
        ]);
    }

    #[Route('/units/{id}', name: 'api_unit', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function unit(Unit $unit): JsonResponse
    {
        $current = $this->contracts->findCurrentForUnit($unit);

        return $this->json([
            'unit' => $this->serializeUnit($unit),
            'current_contract' => $current ? $this->serializeContract($current) : null,
            'documents' => array_map(fn (Document $document) => $this->serializeDocument($document), $this->documents->findForUnit($unit)),
            'payment_months' => $current ? array_map(fn ($month) => [
                'year' => $month->getYear(),
                'month' => $month->getMonth(),
                'amount' => $month->getAmount(),
            ], $this->months->findForContract($current)) : [],
        ]);
    }

    #[Route('/contracts/{id}/payment-months', name: 'api_payment_month', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function markPayment(Request $request, Contract $contract): JsonResponse
    {
        $data = $this->body($request);
        $year = (int) ($data['year'] ?? 0);
        $month = (int) ($data['month'] ?? 0);
        if ($year < 2000 || $month < 1 || $month > 12) {
            return $this->json(['error' => 'year and month are required'], 400);
        }
        if (!$contract->isActive()) {
            return $this->json(['error' => 'An active contract is required.'], 409);
        }
        $row = $this->payments->mark($contract, $year, $month);

        return $this->json(['ok' => true, 'year' => $row->getYear(), 'month' => $row->getMonth()], 201);
    }

    #[Route('/units/{id}/documents', name: 'api_document_create', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function createDocument(Request $request, Unit $unit): JsonResponse
    {
        $data = $this->body($request);
        $document = new Document();
        $document->setUnit($unit);
        $document->setType((string) ($data['type'] ?? 'INNE'));
        $document->setTitle(trim((string) ($data['title'] ?? '')));
        $document->setUploadedAt(new \DateTimeImmutable());
        if ($document->getTitle() === '') {
            return $this->json(['error' => 'title is required'], 400);
        }
        $this->em->persist($document);
        $this->em->flush();

        return $this->json(['ok' => true, 'document' => $this->serializeDocument($document)], 201);
    }

    #[Route('/intents', name: 'api_intent_create', methods: ['POST'])]
    public function createIntent(Request $request): JsonResponse
    {
        $data = $this->body($request);
        try {
            $intent = $this->intentService->create((string) ($data['action'] ?? ''), $data['payload'] ?? $data);
        } catch (\InvalidArgumentException $exception) {
            return $this->json(['error' => $exception->getMessage()], 400);
        }

        return $this->json($this->serializeIntent($intent), 201);
    }

    #[Route('/intents/{id}', name: 'api_intent_get', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function getIntent(DemoIntent $intent): JsonResponse
    {
        return $this->json($this->serializeIntent($intent));
    }

    #[Route('/intents/{id}/confirm', name: 'api_intent_confirm', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function confirmIntent(DemoIntent $intent): JsonResponse
    {
        try {
            $result = $this->intentService->confirm($intent);
        } catch (\RuntimeException $exception) {
            return $this->json(['error' => $exception->getMessage()], 409);
        }

        return $this->json(['ok' => true, 'result' => $result, 'intent' => $this->serializeIntent($intent)]);
    }

    /** @return array<string, mixed> */
    private function body(Request $request): array
    {
        $data = json_decode($request->getContent() ?: '{}', true);

        return is_array($data) ? $data : [];
    }

    /** @return array<string, mixed> */
    private function serializeUnit(Unit $unit): array
    {
        return [
            'id' => $unit->getId(),
            'code' => $unit->getCode(),
            'name' => $unit->getName(),
            'city' => $unit->getCity(),
            'owner' => $unit->getOwner()?->getDisplayName(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeContract(Contract $contract): array
    {
        return [
            'id' => $contract->getId(),
            'status' => $contract->getStatus(),
            'tenant' => $contract->getTenant()?->getDisplayName(),
            'start_date' => $contract->getStartDate()?->format('Y-m-d'),
            'end_date' => $contract->getEndDate()?->format('Y-m-d'),
            'rent' => $contract->getRentAmount(),
            'due_day' => $contract->getDueDay(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeDocument(Document $document): array
    {
        return [
            'id' => $document->getId(),
            'type' => $document->getType(),
            'title' => $document->getTitle(),
            'has_file' => $document->hasFile(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeIntent(DemoIntent $intent): array
    {
        return [
            'id' => $intent->getId(),
            'action' => $intent->getAction(),
            'draft' => $intent->getDraft(),
            'confirmed' => $intent->isConfirmed(),
        ];
    }
}
