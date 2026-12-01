<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\PerformanceStatus;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * Représentation : date de début + statut (scheduled / cancelled).
 * Une représentation annulée n'est jamais supprimée, seulement changée de statut.
 */
#[ORM\Entity]
#[ORM\Table(name: 'performance')]
class Performance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Event $event = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $startsAt;

    #[ORM\Column(type: 'string', enumType: PerformanceStatus::class)]
    private PerformanceStatus $status = PerformanceStatus::Scheduled;

    public function __construct()
    {
        $this->startsAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(?Event $event): self
    {
        $this->event = $event;

        return $this;
    }

    public function getStartsAt(): DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function setStartsAt(DateTimeImmutable $startsAt): self
    {
        $this->startsAt = $startsAt;

        return $this;
    }

    public function getStatus(): PerformanceStatus
    {
        return $this->status;
    }

    public function setStatus(PerformanceStatus $status): self
    {
        $this->status = $status;

        return $this;
    }

    /**
     * Représentation textuelle : spectacle + date (listes EasyAdmin).
     */
    public function __toString(): string
    {
        return sprintf(
            '%s — %s',
            $this->event?->getTitle() ?? 'Spectacle inconnu',
            $this->startsAt->format('d/m/Y H:i'),
        );
    }
}
