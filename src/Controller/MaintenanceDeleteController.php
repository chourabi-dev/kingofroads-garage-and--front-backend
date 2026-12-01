<?php

namespace App\Controller;

use App\Entity\Maintenance;
use App\Service\MaintenanceNumbering;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Deletes a maintenance (and its lines) from the bike pages.
 * The CSRF token id is "delete_maintenance_{id}".
 */
#[IsGranted('ROLE_ADMIN')]
class MaintenanceDeleteController extends AbstractController
{
    #[Route('/admin/maintenance-remove/{id}', name: 'app_maintenance_remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Maintenance $maintenance, Request $request, MaintenanceNumbering $numbering): RedirectResponse
    {
        $redirect = $request->request->get('redirect');
        // only allow local redirects
        if (!\is_string($redirect) || !str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/admin';
        }

        if (!$this->isCsrfTokenValid('delete_maintenance_'.$maintenance->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token, the maintenance was not deleted.');

            return new RedirectResponse($redirect);
        }

        $invoice = $maintenance->getInvoiceNumber();
        $numbering->delete($maintenance); // also closes the gap in the invoice numbering

        $this->addFlash('success', sprintf('Maintenance %s deleted.', $invoice));

        return new RedirectResponse($redirect);
    }
}
