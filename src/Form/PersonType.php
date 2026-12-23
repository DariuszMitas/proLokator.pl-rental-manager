<?php

namespace App\Form;

use App\Entity\Person;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PersonType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, ['label' => 'First name'])
            ->add('lastName', TextType::class, ['label' => 'Last name'])
            ->add('email', EmailType::class, ['label' => 'Email', 'required' => false])
            ->add('phone', TextType::class, ['label' => 'Phone', 'required' => false])
            ->add('address', TextType::class, ['label' => 'Address', 'required' => false])
            ->add('idDocument', TextType::class, ['label' => 'Identity document', 'required' => false])
            ->add('pesel', TextType::class, ['label' => 'PESEL', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Person::class]);
    }
}
