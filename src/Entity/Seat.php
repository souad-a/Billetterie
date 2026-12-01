<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\SeatCategory;
use Doctrine\ORM\Mapping as ORM;

/**
 * Place physique d'une salle (rangée + numéro).
 * Contrainte : une place est unique par (salle, rangée, numéro).
 */
#[ORM\Entity]
#[ORM\Table(name: 'seat')]
#[ORM\UniqueConstraint(name: 'uniq_seat_venue_row_number', columns: ['venue_id', 'row_label', 'number'])]
class Seat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Venue::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Venue $venue = null;

    #[ORM\Column(length: 10)]
    private string $rowLabel = '';

    #[ORM\Column]
    private int $number = 0;

    #[ORM\Column(type: 'string', enumType: SeatCategory::class)]
    private SeatCategory $category = SeatCategory::Stalls;

    #[ORM\Column]
    private bool $active = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVenue(): ?Venue
    {
        return $this->venue;
    }

    public function setVenue(?Venue $venue): self
    {
        $this->venue = $venue;

        return $this;
    }

    public function getRowLabel(): string
    {
        return $this->rowLabel;
    }

    public function setRowLabel(string $rowLabel): self
    {
        $this->rowLabel = $rowLabel;

        return $this;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function setNumber(int $number): self
    {
        $this->number = $number;

        return $this;
    }

    public function getCategory(): SeatCategory
    {
        return $this->category;
    }

    public function setCategory(SeatCategory $category): self
    {
        $this->category = $category;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;

        return $this;
    }
}
