<?php

namespace App\Controller;

use App\Entity\WorkLog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Deletes an entry of a bike's work sheet (only while it is not invoiced yet).
 * The CSRF token id is "delete_work_log_{id}".
 */
#[IsGranted('ROLE_ADMIN')]
class WorkLogController extends AbstractController
{
    #[Route('/admin/work-log-remove/{id}', name: 'app_work_log_remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(WorkLog $workLog, Request $request, EntityManagerInterface $em): RedirectResponse
    {
        $redirect = $request->request->get('redirect');
        // only allow local redirects
        if (!\is_string($redirect) || !str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/admin';
        }

        if (!$this->isCsrfTokenValid('delete_work_log_'.$workLog->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token, the entry was not deleted.');

            return new RedirectResponse($redirect);
        }

        if ($workLog->isInvoiced()) {
            $this->addFlash('danger', sprintf('This work is already on invoice %s, it cannot be deleted.', $workLog->getMaintenance()->getInvoiceNumber()));

            return new RedirectResponse($redirect);
        }

        $em->remove($workLog);
        $em->flush();

        $this->addFlash('success', 'Work entry deleted.');

        return new RedirectResponse($redirect);
    }
}
