<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\LeadStatus;
use App\Repository\LeadRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(LeadRepository $leadRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $stats = $leadRepository->dashboardSummary($user, $isAdmin);
        $pipeline = [];

        foreach (LeadStatus::cases() as $status) {
            $pipeline[] = [
                'label' => $status->value,
                'count' => $stats['byStatus'][$status->value],
            ];
        }

        return $this->render('home/index.html.twig', [
            'stats' => $stats,
            'pipeline' => $pipeline,
            'recentLeads' => $leadRepository->findRecentVisible($user, $isAdmin),
        ]);
    }
}
