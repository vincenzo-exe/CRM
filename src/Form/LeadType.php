<?php

namespace App\Form;

use App\Entity\Lead;
use App\Entity\User;
use App\Enum\LeadSource;
use App\Enum\LeadStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class LeadType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', null, [
                'label' => 'Nom du prospect',
                'attr' => ['placeholder' => 'Ex. Sofia Benali'],
            ])
            ->add('email', null, [
                'label' => 'Adresse e-mail',
                'required' => false,
                'attr' => ['placeholder' => 'nom@exemple.com'],
            ])
            ->add('phone', null, [
                'label' => 'Téléphone',
                'required' => false,
                'attr' => ['placeholder' => 'Optionnel'],
            ])
            ->add('company', null, [
                'label' => 'Entreprise',
                'required' => false,
                'attr' => ['placeholder' => 'Nom de l’entreprise'],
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
            $builder->add('owner', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'email',
                'label' => 'Commercial responsable',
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
