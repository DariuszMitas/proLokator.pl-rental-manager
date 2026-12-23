<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserAccountType;
use App\Repository\UserRepository;
use App\Service\ArchiveService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class UserController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ArchiveService $archive,
    ) {
    }

    #[Route('/admin/users', name: 'app_user_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('user/index.html.twig', [
            'users' => $this->users->findBy([], ['email' => 'ASC']),
        ]);
    }

    #[Route('/admin/users/new', name: 'app_user_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $user = new User();
        $form = $this->createForm(UserAccountType::class, $user);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $user->setRoles(['ROLE_ADMIN']);
            $user->setPassword($this->hasher->hashPassword($user, (string) $form->get('plainPassword')->getData()));
            $this->em->persist($user);
            $this->em->flush();
            $this->addFlash('success', 'Administrator created.');

            return $this->redirectToRoute('app_user_index');
        }

        return $this->render('user/form.html.twig', ['form' => $form, 'title' => 'New administrator']);
    }

    #[Route('/admin/users/{id}/disable', name: 'app_user_disable', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function disable(Request $request, User $user): Response
    {
        if (!$this->isCsrfTokenValid('user_disable_'.$user->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_user_index');
        }
        try {
            $this->archive->setAdminEnabled($user, false);
            $this->addFlash('success', 'Administrator disabled.');
        } catch (\RuntimeException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_user_index');
    }

    #[Route('/admin/users/{id}/enable', name: 'app_user_enable', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function enable(Request $request, User $user): Response
    {
        if (!$this->isCsrfTokenValid('user_enable_'.$user->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');

            return $this->redirectToRoute('app_user_index');
        }
        $this->archive->setAdminEnabled($user, true);
        $this->addFlash('success', 'Administrator enabled.');

        return $this->redirectToRoute('app_user_index');
    }
}
