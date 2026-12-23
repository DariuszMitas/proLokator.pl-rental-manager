<?php

namespace App\Controller;

use App\Entity\DocumentTemplate;
use App\Form\DocumentTemplateType;
use App\Repository\DocumentTemplateRepository;
use App\Service\ContextBuilder;
use App\Service\DocumentGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class TemplateController extends AbstractController
{
    public function __construct(
        private readonly DocumentTemplateRepository $templates,
        private readonly DocumentGenerator $generator,
        private readonly ContextBuilder $context,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('/templates', name: 'app_template_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('template/index.html.twig', [
            'templates' => $this->templates->findBy([], ['type' => 'ASC', 'name' => 'ASC']),
            'placeholderCatalog' => $this->context->placeholderCatalog(),
        ]);
    }

    #[Route('/templates/new', name: 'app_template_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $template = new DocumentTemplate();
        $form = $this->createForm(DocumentTemplateType::class, $template);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('file')->getData();
            if ($file instanceof UploadedFile) {
                $this->generator->storeUploadedTemplate($template, $file->getPathname(), $file->getClientOriginalName());
            }
            $this->em->persist($template);
            $this->em->flush();
            $this->addFlash('success', 'Template uploaded.');

            return $this->redirectToRoute('app_template_index');
        }

        return $this->render('template/form.html.twig', ['form' => $form]);
    }

    #[Route('/templates/{id}/download', name: 'app_template_download', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function download(DocumentTemplate $template): Response
    {
        $path = $this->generator->absoluteTemplatePath($template);
        if (!is_file($path)) {
            throw $this->createNotFoundException();
        }
        $response = new BinaryFileResponse($path);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, basename($path));

        return $response;
    }

    #[Route('/templates/{id}/delete', name: 'app_template_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, DocumentTemplate $template): Response
    {
        if (!$this->isCsrfTokenValid('template_delete_'.$template->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_template_index');
        }
        $path = $this->generator->absoluteTemplatePath($template);
        if (is_file($path)) {
            @unlink($path);
        }
        $this->em->remove($template);
        $this->em->flush();
        $this->addFlash('success', 'Template deleted.');

        return $this->redirectToRoute('app_template_index');
    }
}
