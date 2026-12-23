<?php

namespace App\Form;

use App\Entity\Contract;
use App\Entity\Person;
use App\Repository\PersonRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Range;

class ContractType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $personChoice = [
            'class' => Person::class,
            'choice_label' => static fn (Person $person) => $person->getDisplayName(),
            'query_builder' => static fn (PersonRepository $repository) => $repository->createQueryBuilder('p')
                ->andWhere('p.archivedAt IS NULL')
                ->orderBy('p.lastName', 'ASC'),
            'required' => false,
            'placeholder' => 'None',
        ];

        $builder
            ->add('tenant', EntityType::class, $personChoice + ['label' => 'Tenant'])
            ->add('tenant2', EntityType::class, $personChoice + ['label' => 'Second tenant'])
            ->add('startDate', DateType::class, ['label' => 'Start date', 'widget' => 'single_text', 'required' => false, 'input' => 'datetime_immutable'])
            ->add('endDate', DateType::class, ['label' => 'End date', 'widget' => 'single_text', 'required' => false, 'input' => 'datetime_immutable'])
            ->add('rentAmount', NumberType::class, ['label' => 'Rent (PLN)', 'required' => false, 'scale' => 2])
            ->add('mediaAdvance', NumberType::class, ['label' => 'Media advance (PLN)', 'required' => false, 'scale' => 2])
            ->add('dueDay', IntegerType::class, [
                'label' => 'Due day (1-28)',
                'constraints' => [new Range(min: 1, max: 28)],
            ])
            ->add('depositAmount', NumberType::class, ['label' => 'Deposit (PLN)', 'required' => false, 'scale' => 2])
            ->add('depositPaidAt', DateType::class, ['label' => 'Deposit paid on', 'widget' => 'single_text', 'required' => false, 'input' => 'datetime_immutable']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Contract::class]);
    }
}
