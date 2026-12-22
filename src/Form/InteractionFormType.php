<?php

namespace App\Form;

use App\Entity\Interaction;
use App\Enum\InteractionType as InteractionKind;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class InteractionFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', EnumType::class, [
                'class' => InteractionKind::class,
                'choice_label' => static fn (InteractionKind $type): string => $type->value,
                'label' => 'Type d’échange',
                'constraints' => [
                    new Assert\NotNull(message: 'Choisissez le type d’échange.'),
                ],
            ])
            ->add('interactionDate', DateTimeType::class, [
                'label' => 'Date et heure',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'html5' => true,
                'constraints' => [
                    new Assert\NotNull(message: 'La date de l’interaction est obligatoire.'),
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Résumé de l’échange',
                'attr' => ['rows' => 5, 'maxlength' => 5000],
                'constraints' => [
                    new Assert\NotBlank(message: 'La description de l’échange est obligatoire.'),
                    new Assert\Length(max: 5000, maxMessage: 'La description ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Interaction::class]);
    }
}