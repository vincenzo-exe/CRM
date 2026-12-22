<?php

namespace App\Form;

use App\Entity\Lead;
use App\Entity\User;
use App\Enum\LeadSource;
use App\Enum\LeadStatus;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class LeadType extends AbstractType
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du prospect',
                'attr' => ['placeholder' => 'Ex. Sofia Benali', 'maxlength' => 160],
                'constraints' => [
                    new Assert\NotBlank(message: 'Le nom du prospect est obligatoire.'),
                    new Assert\Length(max: 160, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'required' => false,
                'attr' => ['placeholder' => 'nom@exemple.com', 'maxlength' => 180],
                'constraints' => [
                    new Assert\Email(message: 'Saisissez une adresse e-mail valide.'),
                    new Assert\Length(max: 180, maxMessage: 'L’adresse e-mail ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('phone', TelType::class, [
                'label' => 'Téléphone',
                'required' => false,
                'attr' => ['placeholder' => 'Optionnel', 'maxlength' => 40],
                'constraints' => [
                    new Assert\Length(max: 40, maxMessage: 'Le téléphone ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('company', TextType::class, [
                'label' => 'Entreprise',
                'required' => false,
                'attr' => ['placeholder' => 'Nom de l’entreprise', 'maxlength' => 160],
                'constraints' => [
                    new Assert\Length(max: 160, maxMessage: 'Le nom de l’entreprise ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('source', EnumType::class, [
                'class' => LeadSource::class,
                'choice_label' => static fn (LeadSource $source): string => $source->value,
                'label' => 'Origine du contact',
            ])
            ->add('status', EnumType::class, [
                'class' => LeadStatus::class,
                'choice_label' => static fn (LeadStatus $status): string => $status->value,
                'label' => 'Statut',
            ]);

        if ($options['show_owner']) {
            $commercialUsers = array_values(array_filter(
                $this->users->findAll(),
                static fn (User $user): bool => in_array('ROLE_COMMERCIAL', $user->getRoles(), true),
            ));

            // Keep the current owner available when editing legacy/admin-owned leads.
            // New leads still offer only commercial accounts in the owner selector.
            $lead = $builder->getData();
            $currentOwner = $lead instanceof Lead ? $lead->getOwner() : null;
            if ($currentOwner instanceof User) {
                $currentOwnerIsListed = false;
                foreach ($commercialUsers as $commercialUser) {
                    if ($commercialUser->getId() === $currentOwner->getId()) {
                        $currentOwnerIsListed = true;
                        break;
                    }
                }
                if (!$currentOwnerIsListed) {
                    $commercialUsers[] = $currentOwner;
                }
            }

            $builder->add('owner', EntityType::class, [
                'class' => User::class,
                'choices' => $commercialUsers,
                'choice_label' => 'email',
                'label' => 'Commercial responsable',
                'constraints' => [
                    new Assert\NotNull(message: 'Choisissez le commercial responsable.'),
                ],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Lead::class,
            'show_owner' => false,
        ]);
        $resolver->setAllowedTypes('show_owner', 'bool');
    }
}