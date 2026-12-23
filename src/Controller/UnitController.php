<?php

namespace App\Controller;

use App\Entity\Contract;
use App\Entity\Unit;
use App\Entity\User;
use App\Form\ContractType;
use App\Form\UnitType;
use App\Repository\ContractRepository;
use App\Repository\DocumentRepository;
use App\Repository\NoteRepository;
use App\Repository\PaymentMonthRepository;
use App\Service\ArchiveService;
use App\Service\ContractService;
use App\Service\NoteService;
use App\Service\PaymentMonthService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class UnitController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ContractRepository $contracts,
        private readonly ContractService $contractService,
        private readonly PaymentMonthService $paymentMonths,
        private readonly PaymentMonthRepository $monthRepo,
        private readonly DocumentRepository $documents,
        private readonly NoteRepository $notes,
        private readonly NoteService $noteService,
        private readonly ArchiveService $archive,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route('/units/new', name: 'app_unit_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $unit = new Unit();
        $form = $this->createForm(UnitType::class, $unit);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($unit);
            $this->em->flush();
            $this->addFlash('success', 'Unit saved.');

            return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
        }

        return $this->render('unit/form.html.twig', ['form' => $form, 'title' => 'New unit']);
    }

    #[Route('/units/{id}', name: 'app_unit_card', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function card(Unit $unit): Response
    {
        $current = $this->contracts->findCurrentForUnit($unit);
        $year = (int) $this->clock->now()->format('Y');

        return $this->render('unit/card.html.twig', [
            'unit' => $unit,
            'current' => $current,
            'history' => $this->contracts->findBy(['unit' => $unit], ['id' => 'DESC']),
            'year' => $year,
            'paid' => $current ? $this->monthRepo->mapForYear($current, $year) : [],
            'documents' => $this->documents->findForUnit($unit),
            'notes' => $this->notes->findForUnit($unit),
            'archiveBlock' => $this->archive->canArchiveUnit($unit),
            'currentMonth' => (int) $this->clock->now()->format('n'),
        ]);
    }

    #[Route('/units/{id}/edit', name: 'app_unit_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Unit $unit): Response
    {
        $form = $this->createForm(UnitType::class, $unit);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Unit updated.');

            return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
        }

        return $this->render('unit/form.html.twig', ['form' => $form, 'title' => 'Edit unit']);
    }

    #[Route('/units/{id}/archive', name: 'app_unit_archive', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function archiveUnit(Request $request, Unit $unit): Response
    {
        if (!$this->isCsrfTokenValid('unit_archive_'.$unit->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
        }
        try {
            $this->archive->archiveUnit($unit);
            $this->addFlash('success', 'Unit archived.');
        } catch (\RuntimeException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
    }

    #[Route('/units/{id}/restore', name: 'app_unit_restore', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function restore(Request $request, Unit $unit): Response
    {
        if (!$this->isCsrfTokenValid('unit_restore_'.$unit->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
        }
        $this->archive->restoreUnit($unit);
        $this->addFlash('success', 'Unit restored.');

        return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
    }

    #[Route('/units/{id}/contracts/new', name: 'app_contract_new', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function newContract(Request $request, Unit $unit): Response
    {
        $contract = new Contract();
        $contract->setUnit($unit);
        $form = $this->createForm(ContractType::class, $contract);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->contractService->createActive(
                    $unit,
                    $contract->getTenant(),
                    $contract->getTenant2(),
                    $contract->getStartDate(),
                    $contract->getEndDate(),
                    $contract->getRentAmount(),
                    $contract->getMediaAdvance(),
                    $contract->getDueDay(),
                    $contract->getDepositAmount(),
                    $contract->getDepositPaidAt(),
                );
                $this->addFlash('success', 'Contract created.');

                return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
            } catch (\RuntimeException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('contract/form.html.twig', ['form' => $form, 'unit' => $unit, 'title' => 'New contract']);
    }

    #[Route('/units/{id}/contracts/{cid}/edit', name: 'app_contract_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+', 'cid' => '\d+'])]
    public function editContract(Request $request, Unit $unit, int $cid): Response
    {
        $contract = $this->contracts->find($cid);
        if (!$contract || $contract->getUnit()?->getId() !== $unit->getId()) {
            throw $this->createNotFoundException();
        }
        $form = $this->createForm(ContractType::class, $contract);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->contractService->amend($contract);
                $this->addFlash('success', 'Contract updated.');

                return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
            } catch (\InvalidArgumentException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('contract/form.html.twig', ['form' => $form, 'unit' => $unit, 'title' => 'Edit contract']);
    }

    #[Route('/units/{id}/contracts/{cid}/end', name: 'app_contract_end', methods: ['POST'], requirements: ['id' => '\d+', 'cid' => '\d+'])]
    public function endContract(Request $request, Unit $unit, int $cid): Response
    {
        $contract = $this->contracts->find($cid);
        if (!$contract || $contract->getUnit()?->getId() !== $unit->getId()) {
            throw $this->createNotFoundException();
        }
        if (!$this->isCsrfTokenValid('contract_end_'.$contract->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
        }
        $this->contractService->end($contract);
        $this->addFlash('success', 'Contract ended.');

        return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
    }

    #[Route('/units/{id}/payments/toggle', name: 'app_payment_toggle', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function togglePayment(Request $request, Unit $unit): Response
    {
        if (!$this->isCsrfTokenValid('payment_toggle_'.$unit->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
        }
        try {
            $result = $this->paymentMonths->toggleCurrent($unit);
            $this->addFlash('success', $result ? 'Current month marked as paid.' : 'Current month marked as unpaid.');
        } catch (\RuntimeException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
    }

    #[Route('/units/{id}/payments/{year}/{month}/toggle', name: 'app_payment_month_toggle', methods: ['POST'], requirements: ['id' => '\d+', 'year' => '\d+', 'month' => '\d+'])]
    public function togglePaymentMonth(Request $request, Unit $unit, int $year, int $month): Response
    {
        if (!$this->isCsrfTokenValid('pay_'.$unit->getId().'_'.$year.'_'.$month, (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
        }

        $contract = $this->contracts->findCurrentForUnit($unit);
        if (!$contract || $month < 1 || $month > 12) {
            $this->addFlash('error', 'An active contract is required.');

            return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
        }

        if ($this->monthRepo->findOneFor($contract, $year, $month)) {
            $this->paymentMonths->unmark($contract, $year, $month);
            $this->addFlash('success', sprintf('Month %02d marked as unpaid.', $month));
        } else {
            $this->paymentMonths->mark($contract, $year, $month);
            $this->addFlash('success', sprintf('Month %02d marked as paid.', $month));
        }

        return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
    }

    #[Route('/units/{id}/notes', name: 'app_unit_note', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addNote(Request $request, Unit $unit): Response
    {
        if (!$this->isCsrfTokenValid('unit_note_'.$unit->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
        }
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        try {
            $this->noteService->add($user, (string) $request->request->get('body'), unit: $unit);
            $this->addFlash('success', 'Note added.');
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
    }
}
