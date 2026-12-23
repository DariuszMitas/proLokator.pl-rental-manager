<?php

namespace App\Form;

use App\Entity\DocumentTemplate;
use App\Entity\Unit;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotNull;

class DocumentTemplateType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Name'])
            ->add('type', ChoiceType::class, [
                'label' => 'Type',
                'choices' => ['Lease' => 'UMOWA', 'Amendment' => 'ANEKS'],
            ])
            ->add('unit', EntityType::class, [
                'class' => Unit::class,
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => 'Global template',
                'label' => 'Unit',
            ])
            ->add('file', FileType::class, [
                'label' => 'DOCX file',
                'mapped' => false,
                'constraints' => [
                    new NotNull(),
                    new File(maxSize: '8M', mimeTypes: [
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/zip',
                        'application/octet-stream',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => DocumentTemplate::class]);
    }
}
