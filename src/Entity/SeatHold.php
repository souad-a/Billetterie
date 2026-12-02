<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * Réservation temporaire d'une place pour une représentation (R2).
 * expires_at fixe la fin de la réservation : un hold expiré ne bloque plus la place.
 * Contrainte UNIQUE (performance_id, seat_id) : une place ne peut être tenue
 * que par un seul client à la fois.
 *
 * order_id (nullable) : dérive documentée du modèle cible — permet d'identifier
 * « le hold de la même commande » lors de l'achat, sans casser R2 pour les autres.
 */
#[ORM\Entity]
#[ORM\Table(name: 'seat_hold')]
#[ORM\UniqueConstraint(name: 'uniq_seat_hold_performance_seat', columns: ['performance_id', 'seat_id'])]
class SeatHold
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Performance::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Performance $performance = null;

    #[ORM\ManyToOne(targetEntity: Seat::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Seat $seat = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $expiresAt;

    /**
     * Commande propriétaire de la réservation (null = hold anonyme).
     */
    #[ORM\ManyToOne(targetEntity: Order::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Order $order = null;

    public function __construct()
    {
        $this->expiresAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPerformance(): ?Performance
    {
        return $this->performance;
    }

    public function setPerformance(?Performance $performance): self
    {
        $this->performance = $performance;

        return $this;
    }

    public function getSeat(): ?Seat
    {
        return $this->seat;
    }

    public function setSeat(?Seat $seat): self
    {
        $this->seat = $seat;

        return $this;
    }

    public function getExpiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(DateTimeImmutable $expiresAt): self
    {
        $this->expiresAt = $expiresAt;

        return $this;
    }

    public function getOrder(): ?Order
    {
        return $this->order;
    }

    public function setOrder(?Order $order): self
    {
        $this->order = $order;

        return $this;
    }
}
