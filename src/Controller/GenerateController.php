<?php

namespace App\Controller;

use App\Form\GenerateDocumentType;
use App\Repository\ContractRepository;
use App\Service\DocumentGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class GenerateController extends AbstractController
{
    #[Route('/generate', name: 'app_generate', methods: ['GET', 'POST'])]
    public function generate(Request $request, ContractRepository $contracts, DocumentGenerator $generator): Response
    {
        $unit = null;
        if ($request->query->getInt('unit')) {
            $unit = $contracts->getEntityManager()->find(\App\Entity\Unit::class, $request->query->getInt('unit'));
        }
        $form = $this->createForm(GenerateDocumentType::class, [
            'unit' => $unit,
            'type' => in_array(strtoupper((string) $request->query->get('type', 'UMOWA')), ['UMOWA', 'ANEKS'], true)
                ? strtoupper((string) $request->query->get('type', 'UMOWA'))
                : 'UMOWA',
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $unit = $data['unit'];
            $type = $data['type'];
            $contract = $contracts->findCurrentForUnit($unit);
            try {
                $document = $generator->generate($unit, $contract, $type);
                $this->addFlash('success', 'Document generated.');

                return $this->redirectToRoute('app_document_show', ['id' => $document->getId()]);
            } catch (\RuntimeException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('generate/index.html.twig', ['form' => $form]);
    }
}
