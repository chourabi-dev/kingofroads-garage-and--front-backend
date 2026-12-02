<?php

namespace App\Form;

use App\Entity\WorkLog;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class WorkLogType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('description', TextareaType::class, [
                'label' => 'What did you do?',
                'attr' => ['rows' => 3, 'class' => 'form-control', 'placeholder' => 'e.g. Oil change + oil filter, chain cleaned and lubed, rear brake pads replaced...', 'autofocus' => true],
            ])
            ->add('parts', TextareaType::class, [
                'required' => false,
                'label' => 'Parts / products used (optional)',
                'attr' => ['rows' => 2, 'class' => 'form-control', 'placeholder' => 'e.g. 1× Motul 10W40 (1L), 1× oil filter, 2× brake pads'],
            ])
            ->add('performedAt', DateTimeType::class, [
                'label' => 'Date',
                'widget' => 'single_text',
                'html5' => true,
                'attr' => ['class' => 'form-control'],
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Save',
                'attr' => ['class' => 'btn btn-primary'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => WorkLog::class]);
    }
}
