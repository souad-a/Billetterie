<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\OrderChannel;
use App\Enum\OrderStatus;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * Commande : référencée, horodatée, avec statut et total figé à la vente.
 * Table nommée "orders" car "order" est un mot réservé SQL.
 */
#[ORM\Entity]
#[ORM\Table(name: 'orders')]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private string $reference = '';

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'string', enumType: OrderStatus::class)]
    private OrderStatus $status = OrderStatus::Pending;

    #[ORM\Column]
    private int $totalCents = 0;

    #[ORM\Column(type: 'string', enumType: OrderChannel::class)]
    private OrderChannel $channel = OrderChannel::Online;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): self
    {
        $this->reference = $reference;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    public function setStatus(OrderStatus $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getTotalCents(): int
    {
        return $this->totalCents;
    }

    public function setTotalCents(int $totalCents): self
    {
        $this->totalCents = $totalCents;

        return $this;
    }

    public function getChannel(): OrderChannel
    {
        return $this->channel;
    }

    public function setChannel(OrderChannel $channel): self
    {
        $this->channel = $channel;

        return $this;
    }
}
