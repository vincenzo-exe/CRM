<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        $user = new User();
        $form = $this->createForm(UserType::class, $user, [
            'show_role' => false,
            'require_password' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Public self-registration always creates a commercial, never an admin.
            $user->setRoles(['ROLE_COMMERCIAL']);
            $user->setPassword($passwordHasher->hashPassword(
                $user,
                (string) $form->get('plainPassword')->getData(),
            ));
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Votre compte commercial est créé. Vous pouvez vous connecter.');
            return $this->redirectToRoute('app_login', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('registration/register.html.twig', ['form' => $form]);
    }
}
