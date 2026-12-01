<?php

namespace App\Service;

use App\Entity\Maintenance;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Gapless invoice numbers per year: INV-2026-00001, 00002, ...
 * - assign(): gives the next number of the year to a new maintenance.
 * - delete(): removes a maintenance and shifts the following ones of the same year down by one.
 */
class MaintenanceNumbering
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /** Call just before persisting a new maintenance. */
    public function assign(Maintenance $maintenance): void
    {
        [$from, $to] = $this->yearRange($maintenance);

        $max = (int) $this->em->createQueryBuilder()
            ->select('MAX(m.invoiceSeq)')
            ->from(Maintenance::class, 'm')
            ->where('m.createdAt >= :from AND m.createdAt < :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->getQuery()
            ->getSingleScalarResult();

        $maintenance->setInvoiceSeq($max + 1);
    }

    /** Deletes the maintenance and closes the gap it would leave in the numbering. */
    public function delete(Maintenance $maintenance): void
    {
        $seq = $maintenance->getInvoiceSeq();
        [$from, $to] = $this->yearRange($maintenance);

        $this->em->wrapInTransaction(function () use ($maintenance, $seq, $from, $to): void {
            $this->em->remove($maintenance); // lines are removed by cascade
            $this->em->flush();

            if ($seq !== null) {
                $this->em->createQuery(
                    'UPDATE '.Maintenance::class.' m SET m.invoiceSeq = m.invoiceSeq - 1
                     WHERE m.createdAt >= :from AND m.createdAt < :to AND m.invoiceSeq > :seq'
                )
                    ->setParameter('from', $from)
                    ->setParameter('to', $to)
                    ->setParameter('seq', $seq)
                    ->execute();
            }
        });

        // entities already loaded in memory still hold the old numbers
        $this->em->clear(Maintenance::class);
    }

    /** @return array{0: \DateTime, 1: \DateTime} */
    private function yearRange(Maintenance $maintenance): array
    {
        $year = (int) ($maintenance->getCreatedAt()?->format('Y') ?? date('Y'));

        return [new \DateTime("$year-01-01 00:00:00"), new \DateTime(($year + 1).'-01-01 00:00:00')];
    }
}
