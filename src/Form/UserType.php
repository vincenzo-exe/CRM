<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom complet',
                'attr' => ['maxlength' => 120],
                'constraints' => [
                    new Assert\NotBlank(message: 'Le nom est obligatoire.'),
                    new Assert\Length(max: 120, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'attr' => ['maxlength' => 180],
                'constraints' => [
                    new Assert\NotBlank(message: 'L’adresse e-mail est obligatoire.'),
                    new Assert\Email(message: 'Saisissez une adresse e-mail valide.'),
                    new Assert\Length(max: 180, maxMessage: 'L’adresse e-mail ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ]);

        if ($options['show_role']) {
            $user = $builder->getData();
            $currentRole = $user instanceof User && in_array('ROLE_ADMIN', $user->getRoles(), true)
                ? 'ROLE_ADMIN'
                : 'ROLE_COMMERCIAL';

            $builder->add('role', ChoiceType::class, [
                'mapped' => false,
                'label' => 'Rôle',
                'choices' => [
                    'Administrateur' => 'ROLE_ADMIN',
                    'Commercial' => 'ROLE_COMMERCIAL',
                ],
                'data' => $currentRole,
                'constraints' => [
                    new Assert\NotBlank(message: 'Choisissez un rôle.'),
                    new Assert\Choice(
                        choices: ['ROLE_ADMIN', 'ROLE_COMMERCIAL'],
                        message: 'Choisissez un rôle valide.',
                    ),
                ],
            ]);
        }

        $passwordConstraints = $options['require_password']
            ? [
                new Assert\NotBlank(message: 'Le mot de passe est obligatoire.'),
                new Assert\Length(
                    min: 12,
                    max: 4096,
                    minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
                    maxMessage: 'Le mot de passe ne peut pas dépasser {{ limit }} caractères.',
                ),
            ]
            : [];

        $builder->add('plainPassword', RepeatedType::class, [
            'type' => PasswordType::class,
            'mapped' => false,
            'required' => $options['require_password'],
            'invalid_message' => 'Les deux mots de passe doivent être identiques.',
            'first_options' => [
                'label' => $options['require_password'] ? 'Mot de passe' : 'Nouveau mot de passe (facultatif)',
                'attr' => ['autocomplete' => 'new-password', 'maxlength' => 4096],
            ],
            'second_options' => [
                'label' => 'Confirmer le mot de passe',
                'attr' => ['autocomplete' => 'new-password', 'maxlength' => 4096],
            ],
            'constraints' => $passwordConstraints,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'show_role' => false,
            'require_password' => true,
        ]);
        $resolver->setAllowedTypes('show_role', 'bool');
        $resolver->setAllowedTypes('require_password', 'bool');
    }
}