<?php

namespace App\Controller;

use App\Entity\Person;
use App\Entity\User;
use App\Form\PersonType;
use App\Repository\ContractRepository;
use App\Repository\NoteRepository;
use App\Repository\PersonRepository;
use App\Repository\UnitRepository;
use App\Service\ArchiveService;
use App\Service\NoteService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class PersonController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PersonRepository $people,
        private readonly UnitRepository $units,
        private readonly ContractRepository $contracts,
        private readonly NoteRepository $notes,
        private readonly ArchiveService $archive,
        private readonly NoteService $noteService,
    ) {
    }

    #[Route('/people', name: 'app_person_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $archived = $request->query->getBoolean('archived');

        return $this->render('person/index.html.twig', [
            'people' => $archived ? $this->people->findArchived() : $this->people->findActive(),
            'archived' => $archived,
        ]);
    }

    #[Route('/people/new', name: 'app_person_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $person = new Person();
        $form = $this->createForm(PersonType::class, $person);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($person);
            $this->em->flush();
            $this->addFlash('success', 'Person saved.');

            return $this->redirectToRoute('app_person_show', ['id' => $person->getId()]);
        }

        return $this->render('person/form.html.twig', ['form' => $form, 'title' => 'New person']);
    }

    #[Route('/people/{id}', name: 'app_person_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Person $person): Response
    {
        $owned = $this->units->createQueryBuilder('u')
            ->andWhere('u.owner = :person OR u.proxy = :person')
            ->setParameter('person', $person)
            ->getQuery()->getResult();
        $leased = $this->contracts->createQueryBuilder('c')
            ->andWhere('c.tenant = :person OR c.tenant2 = :person')
            ->setParameter('person', $person)
            ->getQuery()->getResult();

        return $this->render('person/show.html.twig', [
            'person' => $person,
            'owned' => $owned,
            'leased' => $leased,
            'notes' => $this->notes->findForPerson($person),
            'archiveBlock' => $this->archive->canArchivePerson($person),
        ]);
    }

    #[Route('/people/{id}/edit', name: 'app_person_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Person $person): Response
    {
        $form = $this->createForm(PersonType::class, $person);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Person updated.');

            return $this->redirectToRoute('app_person_show', ['id' => $person->getId()]);
        }

        return $this->render('person/form.html.twig', ['form' => $form, 'title' => 'Edit person']);
    }

    #[Route('/people/{id}/archive', name: 'app_person_archive', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function archivePerson(Request $request, Person $person): Response
    {
        if (!$this->isCsrfTokenValid('person_archive_'.$person->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_person_show', ['id' => $person->getId()]);
        }
        try {
            $this->archive->archivePerson($person);
            $this->addFlash('success', 'Person archived.');
        } catch (\RuntimeException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_person_show', ['id' => $person->getId()]);
    }

    #[Route('/people/{id}/restore', name: 'app_person_restore', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function restore(Request $request, Person $person): Response
    {
        if (!$this->isCsrfTokenValid('person_restore_'.$person->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_person_show', ['id' => $person->getId()]);
        }
        $this->archive->restorePerson($person);
        $this->addFlash('success', 'Person restored.');

        return $this->redirectToRoute('app_person_show', ['id' => $person->getId()]);
    }

    #[Route('/people/{id}/notes', name: 'app_person_note', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addNote(Request $request, Person $person): Response
    {
        if (!$this->isCsrfTokenValid('person_note_'.$person->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_person_show', ['id' => $person->getId()]);
        }
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        try {
            $this->noteService->add($user, (string) $request->request->get('body'), person: $person);
            $this->addFlash('success', 'Note added.');
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_person_show', ['id' => $person->getId()]);
    }
}
