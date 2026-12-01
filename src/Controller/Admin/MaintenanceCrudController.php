<?php

namespace App\Controller\Admin;

use App\Entity\Maintenance;
use App\Service\MaintenanceNumbering;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;

/**
 * "Maintenance history": every maintenance of the system, to list / search / view / delete / download the invoice.
 * Maintenances are created from a bike page (New maintenance), so "new" and "edit" are disabled here.
 */
class MaintenanceCrudController extends AbstractCrudController
{
    public function __construct(private readonly MaintenanceNumbering $numbering)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Maintenance::class;
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->numbering->delete($entityInstance); // also closes the gap in the invoice numbering
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Maintenance')
            ->setEntityLabelInPlural('Maintenance history')
            ->setPageTitle(Crud::PAGE_DETAIL, fn (Maintenance $m) => 'Maintenance '.$m->getInvoiceNumber())
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['id', 'note', 'bike.plate', 'bike.model', 'bike.vin', 'bike.client.fullname', 'bike.client.phone'])
            ->setPaginatorPageSize(20)
            ->showEntityActionsInlined();
    }

    public function configureActions(Actions $actions): Actions
    {
        $invoice = Action::new('invoice', 'PDF', 'fa fa-file-pdf')
            ->linkToRoute('admin_maintenance_invoice', fn (Maintenance $m) => ['id' => $m->getId()])
            ->setHtmlAttributes(['target' => '_blank']);

        return $actions
            ->disable(Action::NEW, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $invoice)
            ->add(Crud::PAGE_DETAIL, $invoice->setCssClass('btn btn-secondary'));
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('bike'))
            ->add(DateTimeFilter::new('createdAt', 'Date'));
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnIndex()->hideOnForm(),
            TextField::new('invoiceNumber', 'Invoice')->setVirtual(true)->onlyOnIndex()
                ->setSortable(false),
            DateTimeField::new('createdAt', 'Date')->setFormat('dd/MM/yyyy HH:mm'),
            TextField::new('bikeInfo', 'Bike')->setVirtual(true)
                ->setTemplatePath('admin/maintenance/bike-column.html.twig')
                ->setSortable(false),
            TextField::new('clientInfo', 'Client')->setVirtual(true)
                ->setTemplatePath('admin/maintenance/client-column.html.twig')
                ->setSortable(false),
            NumberField::new('odometer', 'Odometer (km)')->setNumDecimals(0),
            TextField::new('items', 'Actions & products')->setVirtual(true)
                ->setTemplatePath('admin/maintenance/items-column.html.twig')
                ->setSortable(false),
            TextField::new('totalHt', 'Total')->setVirtual(true)
                ->setTemplatePath('admin/maintenance/total-column.html.twig')
                ->setSortable(false),
            TextareaField::new('note')->onlyOnDetail(),
            TextField::new('detailLines', 'Invoice lines')->setVirtual(true)
                ->setTemplatePath('admin/maintenance/lines-detail.html.twig')
                ->onlyOnDetail(),
        ];
    }
}
