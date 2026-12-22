<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/users')]
#[IsGranted('ROLE_ADMIN')]
final class AdminUserController extends AbstractController
{
    #[Route('', name: 'admin_user_index', methods: ['GET'])]
    public function index(UserRepository $users): Response
    {
        return $this->render('admin/user/index.html.twig', [
            'users' => $users->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'admin_user_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
    ): Response {
        $user = new User();
        $form = $this->createForm(UserType::class, $user, [
            'show_role' => true,
            'require_password' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setRoles([(string) $form->get('role')->getData()]);
            $user->setPassword($passwordHasher->hashPassword(
                $user,
                (string) $form->get('plainPassword')->getData(),
            ));
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Le compte a été créé.');
            return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/user/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/edit', name: 'admin_user_edit', methods: ['GET', 'POST'])]
    public function edit(
        User $user,
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        UserRepository $users,
    ): Response {
        if ($user->getId() === $this->getUser()?->getId()) {
            throw $this->createAccessDeniedException('Modifiez un autre compte depuis cette page.');
        }

        $form = $this->createForm(UserType::class, $user, [
            'show_role' => true,
            'require_password' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $newPassword = $form->get('plainPassword')->getData();
            $newRole = (string) $form->get('role')->getData();
            $demotingLastAdmin = in_array('ROLE_ADMIN', $user->getRoles(), true)
                && $newRole !== 'ROLE_ADMIN'
                && $this->countAdministrators($users) <= 1;

            if ($demotingLastAdmin) {
                $form->get('role')->addError(new FormError('Il faut conserver au moins un administrateur.'));
            } elseif (
                is_string($newPassword)
                && $newPassword !== ''
                && (mb_strlen($newPassword) < 12 || mb_strlen($newPassword) > 4096)
            ) {
                $form->get('plainPassword')->addError(
                    new FormError('Le nouveau mot de passe doit contenir entre 12 et 4096 caractères.'),
                );
            } else {
                $user->setRoles([$newRole]);
                if (is_string($newPassword) && $newPassword !== '') {
                    $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
                }
                $entityManager->flush();

                $this->addFlash('success', 'Le compte a été modifié.');
                return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('admin/user/edit.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_user_delete', methods: ['POST'])]
    public function delete(
        User $user,
        Request $request,
        EntityManagerInterface $entityManager,
        UserRepository $users,
    ): Response {
        if ($user->getId() === $this->getUser()?->getId()) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
            return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        if (!$this->isCsrfTokenValid(
            'delete-user'.$user->getId(),
            $request->getPayload()->getString('_token'),
        )) {
            $this->addFlash('danger', 'Le formulaire a expiré. Réessayez.');
            return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true) && $this->countAdministrators($users) <= 1) {
            $this->addFlash('danger', 'Il faut conserver au moins un administrateur.');
            return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        if ($user->getLeads()->count() > 0) {
            $this->addFlash('danger', 'Réaffectez ses prospects avant de supprimer ce compte.');
            return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        $entityManager->remove($user);
        $entityManager->flush();
        $this->addFlash('success', 'Le compte a été supprimé.');

        return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
    }

    private function countAdministrators(UserRepository $users): int
    {
        $count = 0;
        foreach ($users->findAll() as $user) {
            if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
                ++$count;
            }
        }

        return $count;
    }
}