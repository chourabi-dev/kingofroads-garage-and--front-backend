<?php

namespace App\Form;

use App\Entity\Bike;
use App\Entity\Maintenance;
use App\Entity\WorkLog;
use App\Repository\WorkLogRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MaintenanceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('note', TextareaType::class, [
                'required' => false,
                'label' => 'Note',
                'attr' => ['rows' => 5, 'class' => 'form-control', 'placeholder' => 'Describe the work done, observations, recommendations...'],
            ])

             ->add('odometer', NumberType::class, [
                'required' => false,
                'label' => 'Odometer (km)',
                'attr' => [ 'class' => 'form-control'],
            ])
            ->add('lines', CollectionType::class, [
                'entry_type' => MaintenanceLineType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'label' => false,
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Save',
                'attr' => ['class' => 'btn btn-primary'],
            ]);

        // Work-sheet entries of this bike that are not invoiced yet. They are all ticked by default; the
        // ones still ticked when the maintenance is saved get attached to it (= marked as invoiced).
        // Not mapped: the controller does the attaching. The query only offers this bike's pending
        // entries, so nothing else can be submitted.
        $bike = $options['bike'];
        if ($bike instanceof Bike) {
            $builder->add('workLogs', EntityType::class, [
                'class' => WorkLog::class,
                'mapped' => false,
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'label' => false,
                'choice_label' => fn (WorkLog $w) => mb_strimwidth((string) $w->getDescription(), 0, 80, '…'),
                'query_builder' => fn (WorkLogRepository $repo) => $repo->pendingQueryBuilder($bike),
                'data' => $bike->getPendingWorkLogs(),
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Maintenance::class,
            // the bike the maintenance is created for; enables the "work done, not invoiced yet" checklist
            'bike' => null,
        ]);
        $resolver->setAllowedTypes('bike', ['null', Bike::class]);
    }
}
