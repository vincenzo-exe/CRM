<?php

namespace App\Controller;

use App\Entity\Lead;
use App\Entity\User;
use App\Enum\LeadStatus;
use App\Form\LeadType;
use App\Repository\LeadRepository;
use App\Security\Voter\LeadVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/leads')]
final class LeadController extends AbstractController
{
    #[Route('', name: 'app_lead_index', methods: ['GET'])]
    public function index(Request $request, LeadRepository $leadRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $search = trim((string) $request->query->get('q', ''));
        $status = LeadStatus::tryFrom((string) $request->query->get('status', ''));

        return $this->render('lead/index.html.twig', [
            'leads' => $leadRepository->findVisible($user, $this->isGranted('ROLE_ADMIN'), $search, $status),
            'search' => $search,
            'currentStatus' => $status,
            'statuses' => LeadStatus::cases(),
        ]);
    }

    #[Route('/new', name: 'app_lead_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $lead = new Lead();
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        if (!$isAdmin && $this->getUser() instanceof User) {
            $lead->setOwner($this->getUser());
        }
        $form = $this->createForm(LeadType::class, $lead, ['show_owner' => $isAdmin]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$isAdmin && $this->getUser() instanceof User) {
                $lead->setOwner($this->getUser());
            }
            $entityManager->persist($lead);
            $entityManager->flush();
            return $this->redirectToRoute('app_lead_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('lead/new.html.twig', ['lead' => $lead, 'form' => $form]);
    }

    #[Route('/{id}', name: 'app_lead_show', methods: ['GET'])]
    public function show(Lead $lead): Response
    {
        $this->denyAccessUnlessGranted(LeadVoter::VIEW, $lead);
        return $this->render('lead/show.html.twig', ['lead' => $lead]);
    }

    #[Route('/{id}/edit', name: 'app_lead_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Lead $lead, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(LeadVoter::EDIT, $lead);
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $form = $this->createForm(LeadType::class, $lead, ['show_owner' => $isAdmin]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$isAdmin && $this->getUser() instanceof User) {
                $lead->setOwner($this->getUser());
            }
            $entityManager->flush();
            return $this->redirectToRoute('app_lead_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('lead/edit.html.twig', ['lead' => $lead, 'form' => $form]);
    }

    #[Route('/{id}', name: 'app_lead_delete', methods: ['POST'])]
    public function delete(Request $request, Lead $lead, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(LeadVoter::DELETE, $lead);
        if ($this->isCsrfTokenValid('delete'.$lead->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($lead);
            $entityManager->flush();
        }
        return $this->redirectToRoute('app_lead_index', [], Response::HTTP_SEE_OTHER);
    }
}