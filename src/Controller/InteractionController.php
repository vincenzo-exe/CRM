<?php

namespace App\Controller;

use App\Entity\Interaction;
use App\Entity\Lead;
use App\Form\InteractionFormType;
use App\Security\Voter\LeadVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/leads/{lead}/interactions')]
final class InteractionController extends AbstractController
{
    #[Route('/new', name: 'app_interaction_new', methods: ['GET', 'POST'])]
    public function new(
        Lead $lead,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessGranted(LeadVoter::INTERACT, $lead);

        $interaction = (new Interaction())->setLead($lead);
        $form = $this->createForm(InteractionFormType::class, $interaction);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $lead->addInteraction($interaction);
            $entityManager->persist($interaction);
            $entityManager->flush();

            $this->addFlash('success', 'L’échange a été ajouté à l’historique.');
            return $this->redirectToRoute('app_lead_show', ['id' => $lead->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('interaction/new.html.twig', [
            'lead' => $lead,
            'form' => $form,
        ]);
    }

    #[Route('/{interaction}/delete', name: 'app_interaction_delete', methods: ['POST'])]
    public function delete(
        Lead $lead,
        Interaction $interaction,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessGranted(LeadVoter::INTERACT, $lead);

        // Prevent an interaction ID from another lead being used under this URL.
        if ($interaction->getLead()?->getId() !== $lead->getId()) {
            throw $this->createNotFoundException();
        }

        if ($this->isCsrfTokenValid(
            'delete-interaction'.$interaction->getId(),
            $request->getPayload()->getString('_token'),
        )) {
            $entityManager->remove($interaction);
            $entityManager->flush();
            $this->addFlash('success', 'L’échange a été supprimé.');
        } else {
            $this->addFlash('danger', 'Le formulaire a expiré. Réessayez.');
        }

        return $this->redirectToRoute('app_lead_show', ['id' => $lead->getId()], Response::HTTP_SEE_OTHER);
    }
}
