<?php

namespace App\Entity;

use App\Repository\WorkLogRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * One line of a bike's "work sheet": something the mechanic did on the bike.
 *
 * While `maintenance` is null the entry is "pending" (not invoiced yet) and is suggested on the
 * "New maintenance" page. Once it is attached to a maintenance (= an invoice) it is "invoiced".
 * Deleting the maintenance puts the entries back to pending (ON DELETE SET NULL).
 */
#[ORM\Entity(repositoryClass: WorkLogRepository::class)]
class WorkLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'workLogs')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Bike $bike = null;

    /** The invoice this work ended up on. Null = not invoiced yet. */
    #[ORM\ManyToOne(inversedBy: 'workLogs')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Maintenance $maintenance = null;

    /** What was done on the bike. */
    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Please describe what you did.')]
    private ?string $description = null;

    /** Optional: parts / consumables used, so nothing is forgotten on the invoice. */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $parts = null;

    /** When the work was done (editable, defaults to now). */
    #[ORM\Column]
    private ?\DateTime $performedAt = null;

    #[ORM\Column]
    private ?\DateTime $createdAt = null;

    public function __construct()
    {
        $this->performedAt = new \DateTime();
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBike(): ?Bike
    {
        return $this->bike;
    }

    public function setBike(?Bike $bike): static
    {
        $this->bike = $bike;

        return $this;
    }

    public function getMaintenance(): ?Maintenance
    {
        return $this->maintenance;
    }

    public function setMaintenance(?Maintenance $maintenance): static
    {
        $this->maintenance = $maintenance;

        return $this;
    }

    public function isInvoiced(): bool
    {
        return $this->maintenance !== null;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description !== null ? trim($description) : null;

        return $this;
    }

    public function getParts(): ?string
    {
        return $this->parts;
    }

    public function setParts(?string $parts): static
    {
        $parts = $parts !== null ? trim($parts) : null;
        $this->parts = $parts === '' ? null : $parts;

        return $this;
    }

    public function getPerformedAt(): ?\DateTime
    {
        return $this->performedAt;
    }

    public function setPerformedAt(\DateTime $performedAt): static
    {
        $this->performedAt = $performedAt;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTime $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
