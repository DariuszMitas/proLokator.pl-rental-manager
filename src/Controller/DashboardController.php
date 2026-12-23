<?php

namespace App\Controller;

use App\Repository\UnitRepository;
use App\Service\PortfolioService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        return $this->redirectToRoute('app_dashboard');
    }

    #[Route('/units', name: 'app_dashboard')]
    public function index(Request $request, UnitRepository $units, PortfolioService $portfolio): Response
    {
        $archived = $request->query->getBoolean('archived');
        $list = $archived ? $units->findArchived() : $units->findActive();

        return $this->render('dashboard/index.html.twig', [
            'archived' => $archived,
            'summary' => $portfolio->summarize($list),
        ]);
    }
}
