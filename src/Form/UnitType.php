<?php

namespace App\Form;

use App\Entity\Person;
use App\Entity\Unit;
use App\Repository\PersonRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UnitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $personChoice = [
            'class' => Person::class,
            'choice_label' => static fn (Person $person) => $person->getDisplayName(),
            'query_builder' => static fn (PersonRepository $repository) => $repository->createQueryBuilder('p')
                ->andWhere('p.archivedAt IS NULL')
                ->orderBy('p.lastName', 'ASC'),
        ];

        $builder
            ->add('code', TextType::class, ['label' => 'Short code'])
            ->add('name', TextType::class, ['label' => 'Name'])
            ->add('type', ChoiceType::class, ['label' => 'Type', 'choices' => array_flip(Unit::TYPES)])
            ->add('address', TextType::class, ['label' => 'Address', 'required' => false])
            ->add('city', TextType::class, ['label' => 'City', 'required' => false])
            ->add('owner', EntityType::class, $personChoice + ['label' => 'Owner'])
            ->add('proxy', EntityType::class, $personChoice + ['label' => 'Proxy', 'required' => false, 'placeholder' => 'None']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Unit::class]);
    }
}
