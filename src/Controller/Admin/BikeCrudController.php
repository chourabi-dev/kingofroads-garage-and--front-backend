<?php

namespace App\Controller\Admin;

use App\Entity\Bike;
use App\Entity\Maintenance;
use App\Entity\WorkLog;
use App\Form\MaintenanceType; 
use App\Form\WorkLogType;
use App\Repository\BikeRepository;
use App\Repository\WorkLogRepository;
use App\Service\MaintenanceNumbering;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class BikeCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly BikeRepository $bikeReportRepository,
        private readonly MaintenanceNumbering $numbering,
        private readonly WorkLogRepository $workLogRepository
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Bike::class;
    }

    public function configureActions(Actions $actions): Actions
    {
        $history = Action::new('history', 'Bike history', 'fa fa-clock-rotate-left')
            ->linkToCrudAction('history');

        $workSheet = Action::new('workSheet', 'Work sheet', 'fa fa-clipboard-list')
            ->linkToCrudAction('workSheet');

        $addMaintenance = Action::new('addMaintenance', 'New maintenance', 'fa fa-plus')
            ->linkToCrudAction('addMaintenance')
            ->setCssClass('btn btn-primary');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $workSheet)
            ->add(Crud::PAGE_INDEX, $history)
            ->add(Crud::PAGE_DETAIL, $workSheet->setCssClass('btn btn-warning'))
            ->add(Crud::PAGE_DETAIL, $history->setCssClass('btn btn-secondary'))
            ->add(Crud::PAGE_DETAIL, $addMaintenance);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm()->hideOnIndex(),
            TextField::new('info')->setTemplatePath("admin/bike/bike-info-column.html.twig")->hideOnForm(),
            AssociationField::new('client')->setTemplatePath("admin/bike/client-column.html.twig")->hideOnForm(),
            TextField::new('workSheetSummary', 'Work sheet')
                ->setVirtual(true)
                ->setTemplatePath('admin/bike/work-sheet-summary.html.twig')
                ->onlyOnDetail(),
            TextField::new('maintenanceHistory', 'Maintenance history')
                ->setVirtual(true)
                ->setTemplatePath('admin/bike/maintenance-summary.html.twig')
                ->onlyOnDetail(),


            AssociationField::new('client')->setLabel("client")->setColumns(12)->hideOnIndex(),
            AssociationField::new('make')->setLabel("Brand")->setColumns(6)->hideOnIndex(),
            TextField::new('model')->setColumns(6)->hideOnIndex(),
            NumberField::new('mileage')->setColumns(12)->hideOnIndex(),


            NumberField::new('cc')->setColumns(12)->hideOnIndex(), 
            NumberField::new('year')->setColumns(6)->hideOnIndex(),

            TextField::new('plate')->setColumns(6)->hideOnIndex(), 
            TextField::new('vin')->setColumns(12)->hideOnIndex(), 
            
            
        ];
    }



    

    /**
     * Bike history: reports sent by the client + maintenance history (invoices).
     */
    public function history(AdminContext $context): Response
    {
        $bike = $this->getBikeFromContext($context);

        $reports = $bike->getBikeReports()->toArray();
        usort($reports, fn ($a, $b) => $b->getCreatedAt() <=> $a->getCreatedAt());

        return $this->render('admin/bike/history.html.twig', [
            'bike' => $bike,
            'reports' => $reports,
            'maintenances' => $bike->getMaintenances(),
            'add_url' => $this->adminUrlGenerator
                ->unsetAll()
                ->setController(self::class)
                ->setAction('addMaintenance')
                ->setEntityId($bike->getId())
                ->generateUrl(),
            'detail_url' => $this->detailUrl($bike),
        ]);
    }

    /**
     * Work sheet: the mechanic notes here, as it happens, what was done on the bike. The entries that are not
     * invoiced yet are offered as a checklist on the "New maintenance" page.
     * The same form adds an entry, or edits one when ?editLog={id} is given (pending entries only).
     */
    public function workSheet(AdminContext $context, Request $request): Response
    {
        $bike = $this->getBikeFromContext($context);

        $editId = $request->query->getInt('editLog');
        $workLog = null;
        if ($editId > 0) {
            $workLog = $this->workLogRepository->find($editId);
            if (!$workLog instanceof WorkLog || $workLog->getBike() !== $bike || $workLog->isInvoiced()) {
                throw new NotFoundHttpException('Work entry not found, or already invoiced.');
            }
        }

        if ($workLog === null) {
            $workLog = new WorkLog();
            $workLog->setBike($bike);
        }

        $form = $this->createForm(WorkLogType::class, $workLog);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $isNew = $workLog->getId() === null;
            $this->em->persist($workLog);
            $this->em->flush();

            $this->addFlash('success', $isNew ? 'Work added to the sheet.' : 'Work entry updated.');

            return new RedirectResponse($this->workSheetUrl($bike));
        }

        $pending = $this->workLogRepository->findPending($bike);
        $editUrls = [];
        foreach ($pending as $log) {
            $editUrls[$log->getId()] = $this->workSheetUrl($bike, $log->getId());
        }

        return $this->render('admin/bike/work-sheet.html.twig', [
            'bike' => $bike,
            'form' => $form,
            'editing' => $workLog->getId() !== null,
            'pending' => $pending,
            'invoiced' => $this->workLogRepository->findInvoiced($bike),
            'edit_urls' => $editUrls,
            'sheet_url' => $this->workSheetUrl($bike),
            'detail_url' => $this->detailUrl($bike),
            'add_maintenance_url' => $this->addMaintenanceUrl($bike),
        ]);
    }

    /**
     * New maintenance page. After saving we go back to the bike details page.
     */
    public function addMaintenance(AdminContext $context, Request $request): Response
    {
        $bike = $this->getBikeFromContext($context);

        $maintenance = new Maintenance();
        $maintenance->setBike($bike);

        $form = $this->createForm(MaintenanceType::class, $maintenance, ['bike' => $bike]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $bike->addMaintenance($maintenance);
            $this->numbering->assign($maintenance);

            // work-sheet entries still ticked = invoiced by this maintenance
            $invoicedWork = $form->has('workLogs') ? $form->get('workLogs')->getData() : [];
            foreach ($invoicedWork as $workLog) {
                $maintenance->addWorkLog($workLog);
            }

            // UPDATE BIKE ODO
            $bike->setMileage($maintenance->getOdometer());


            $this->em->persist($maintenance);
            $this->em->persist($bike);
            $this->em->flush();
            
            $this->addFlash('success', 'Maintenance saved.');

            return new RedirectResponse($this->detailUrl($bike));
        }

        $pending = [];
        foreach ($this->workLogRepository->findPending($bike) as $log) {
            $pending[$log->getId()] = $log; // keyed by id so the template can match them to the checkboxes
        }

        return $this->render('admin/bike/maintenance-new.html.twig', [
            'bike' => $bike,
            'form' => $form,
            'cancel_url' => $this->detailUrl($bike),
            'pending_work' => $pending,
            'work_sheet_url' => $this->workSheetUrl($bike),
        ]);
    }

    private function workSheetUrl(Bike $bike, ?int $editLogId = null): string
    {
        $url = $this->adminUrlGenerator
            ->unsetAll()
            ->setController(self::class)
            ->setAction('workSheet')
            ->setEntityId($bike->getId());

        if ($editLogId !== null) {
            $url->set('editLog', $editLogId);
        }

        return $url->generateUrl();
    }

    private function addMaintenanceUrl(Bike $bike): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController(self::class)
            ->setAction('addMaintenance')
            ->setEntityId($bike->getId())
            ->generateUrl();
    }

    private function detailUrl(Bike $bike): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController(self::class)
            ->setAction(Action::DETAIL)
            ->setEntityId($bike->getId())
            ->generateUrl();
    }

    private function getBikeFromContext(AdminContext $context): Bike
    { 
        $bikeID = $context->getRequest()->query->get("entityId");
 
        $bike = $this->bikeReportRepository->findOneBy(['id'=>$bikeID]);
 

        if (!$bike instanceof Bike) {
            throw new NotFoundHttpException('Bike not found.');
        }

        return $bike;
    }
}
