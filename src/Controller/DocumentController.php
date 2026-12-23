<?php

namespace App\Controller;

use App\Entity\Document;
use App\Entity\Unit;
use App\Entity\User;
use App\Form\DocumentType;
use App\Repository\DocumentRepository;
use App\Repository\NoteRepository;
use App\Service\DocumentGenerator;
use App\Service\NoteService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class DocumentController extends AbstractController
{
    public function __construct(
        private readonly DocumentRepository $documents,
        private readonly NoteRepository $notes,
        private readonly NoteService $noteService,
        private readonly DocumentGenerator $generator,
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route('/documents', name: 'app_document_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('document/index.html.twig', [
            'documents' => $this->documents->findBy([], ['uploadedAt' => 'DESC']),
        ]);
    }

    #[Route('/units/{id}/documents/new', name: 'app_document_new', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function new(Request $request, Unit $unit): Response
    {
        $document = new Document();
        $document->setUnit($unit);
        $form = $this->createForm(DocumentType::class, $document);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $document->setUploadedAt($this->clock->now());
            $document->setIssuedOn($this->clock->now()->setTime(0, 0));
            $file = $form->get('file')->getData();
            if ($file instanceof UploadedFile) {
                $rel = sprintf('u%d/%s-%s', $unit->getId(), bin2hex(random_bytes(6)), preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName()));
                $target = $this->generator->uploadsDir().'/'.$rel;
                $targetDir = dirname($target);
                $this->generator->ensureWritableDirectory($targetDir);
                $file->move($targetDir, basename($target));
                $document->setStoragePath($rel);
                $document->setOriginalName($file->getClientOriginalName());
                $document->setMimeType($file->getClientMimeType());
                $document->setSize(is_file($target) ? (int) filesize($target) : null);
            }
            $this->em->persist($document);
            $this->em->flush();
            $this->addFlash('success', 'Document saved.');

            return $this->redirectToRoute('app_unit_card', ['id' => $unit->getId()]);
        }

        return $this->render('document/form.html.twig', ['form' => $form, 'unit' => $unit]);
    }

    #[Route('/documents/{id}', name: 'app_document_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Document $document): Response
    {
        return $this->render('document/show.html.twig', [
            'document' => $document,
            'notes' => $this->notes->findForDocument($document),
        ]);
    }

    #[Route('/documents/{id}/download', name: 'app_document_download', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function download(Document $document): Response
    {
        $path = $this->generator->absoluteDocumentPath($document);
        if (!$path || !is_file($path)) {
            throw $this->createNotFoundException('This document has no file.');
        }
        $response = new BinaryFileResponse($path);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $document->getOriginalName() ?: basename($path));

        return $response;
    }

    #[Route('/documents/{id}/delete', name: 'app_document_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Document $document): Response
    {
        if (!$this->isCsrfTokenValid('document_delete_'.$document->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_document_index');
        }
        $unitId = $document->getUnit()?->getId();
        $path = $this->generator->absoluteDocumentPath($document);
        if ($path && is_file($path)) {
            @unlink($path);
        }
        $this->em->remove($document);
        $this->em->flush();
        $this->addFlash('success', 'Document deleted.');

        return $unitId ? $this->redirectToRoute('app_unit_card', ['id' => $unitId]) : $this->redirectToRoute('app_document_index');
    }

    #[Route('/documents/{id}/notes', name: 'app_document_note', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addNote(Request $request, Document $document): Response
    {
        if (!$this->isCsrfTokenValid('document_note_'.$document->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_document_show', ['id' => $document->getId()]);
        }
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        try {
            $this->noteService->add($user, (string) $request->request->get('body'), document: $document);
            $this->addFlash('success', 'Note added.');
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_document_show', ['id' => $document->getId()]);
    }
}
