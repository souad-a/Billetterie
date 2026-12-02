<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Order;
use App\Entity\Performance;
use App\Entity\Seat;
use App\Entity\SeatHold;
use App\Entity\Tariff;
use App\Entity\Ticket;
use App\Enum\OrderStatus;
use App\Enum\TicketStatus;
use App\Exception\SeatAlreadySoldException;
use DateTimeImmutable;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Règles métier de vente (R1-R4) :
 *
 *  R1 — une place ne se vend qu'une fois par représentation :
 *       checks applicatifs + contrainte UNIQUE (performance_id, seat_id)
 *       + transaction Doctrine lors de l'achat.
 *  R2 — une place choisie est tenue temporairement (SeatHold.expires_at) ;
 *       un hold expiré ne bloque plus et peut être purgé.
 *  R3 — annuler une commande change les statuts (jamais de suppression).
 *  R4 — le prix est figé dans Ticket.unit_price_cents au moment de la vente.
 */
final class TicketService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * R2 : réserve temporairement une place pour une représentation.
     *
     * @param int      $ttlMinutes durée de validité du hold (négatif = déjà expiré, utile pour les tests)
     * @param Order|null $order    commande propriétaire du hold (« hold de la même commande »)
     *
     * @throws SeatAlreadySoldException si la place est vendue ou déjà tenue par autrui
     */
    public function holdSeat(
        Performance $performance,
        Seat $seat,
        int $ttlMinutes = 10,
        ?Order $order = null,
    ): SeatHold {
        $this->assertSeatIsActive($seat);
        // Purge préalable : un hold expiré occuperait l'UNIQUE et bloquerait le nouveau
        $this->purgeExpiredHoldsFor($performance, $seat);

        $activeTicket = $this->findActiveTicket($performance, $seat);
        if (null !== $activeTicket) {
            throw new SeatAlreadySoldException(
                sprintf('La place %s est déjà vendue pour cette représentation.', $this->seatLabel($seat)),
            );
        }

        $activeHold = $this->findActiveHold($performance, $seat);
        if (null !== $activeHold) {
            // Idempotence : la même commande qui retient déjà sa place récupère son hold
            if (null !== $order && $activeHold->getOrder() === $order) {
                return $activeHold;
            }

            throw new SeatAlreadySoldException(
                sprintf('La place %s est déjà réservée par un autre client.', $this->seatLabel($seat)),
            );
        }

        $hold = new SeatHold();
        $hold->setPerformance($performance);
        $hold->setSeat($seat);
        $hold->setOrder($order);
        $hold->setExpiresAt(
            (new DateTimeImmutable())->modify(sprintf('%+d minutes', $ttlMinutes)),
        );

        try {
            $this->entityManager->persist($hold);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException $e) {
            // Filet R1 : deux clients ont créé le hold simultanément
            $this->entityManager->detach($hold);

            throw new SeatAlreadySoldException(
                sprintf('La place %s vient d\'être réservée par un autre client (course).', $this->seatLabel($seat)),
                0,
                $e,
            );
        }

        return $hold;
    }

    /**
     * R1 + R4 : vend la place. Exécuté dans une transaction Doctrine, la contrainte
     * UNIQUE (performance_id, seat_id) servant de filet contre la concurrence.
     *
     * @throws SeatAlreadySoldException si la place est vendue/t tenue (ou course détectée en base)
     */
    public function purchase(
        Performance $performance,
        Seat $seat,
        Tariff $tariff,
        Order $order,
    ): Ticket {
        $this->assertSeatIsActive($seat);
        $this->purgeExpiredHoldsFor($performance, $seat);

        // --- Vérifications applicatives (avant transaction, message clair) ---
        if (null !== $this->findActiveTicket($performance, $seat)) {
            throw new SeatAlreadySoldException(
                sprintf('La place %s est déjà vendue pour cette représentation.', $this->seatLabel($seat)),
            );
        }

        $activeHold = $this->findActiveHold($performance, $seat);
        if (null !== $activeHold && $activeHold->getOrder() !== $order) {
            throw new SeatAlreadySoldException(
                sprintf('La place %s est réservée par un autre client.', $this->seatLabel($seat)),
            );
        }

        // --- Transaction : l'insert est protégé par l'UNIQUE en base (R1) ---
        try {
            return $this->entityManager->wrapInTransaction(
                function () use ($performance, $seat, $tariff, $order, $activeHold): Ticket {
                    // Le hold de la même commande est consommé par l'achat (R2)
                    if (null !== $activeHold) {
                        $this->entityManager->remove($activeHold);
                    }

                    $ticket = new Ticket();
                    $ticket->setOrder($order);
                    $ticket->setPerformance($performance);
                    $ticket->setSeat($seat);
                    $ticket->setTariff($tariff);
                    // R4 : prix figé au moment exact de la vente
                    $ticket->setUnitPriceCents($tariff->getPriceCents());
                    // Un billet suit le statut de sa commande (payée = billet payé)
                    $ticket->setStatus(
                        OrderStatus::Paid === $order->getStatus()
                            ? TicketStatus::Paid
                            : TicketStatus::Pending,
                    );

                    $this->entityManager->persist($ticket);

                    // wrapInTransaction flush + commit après le callback
                    return $ticket;
                },
            );
        } catch (UniqueConstraintViolationException $e) {
            // L'EntityManager est fermé par wrapInTransaction : un resetManager()
            // est nécessaire avant toute nouvelle utilisation (comportement ORM 3).
            throw new SeatAlreadySoldException(
                sprintf('La place %s vient d\'être vendue par un autre client (course).', $this->seatLabel($seat)),
                0,
                $e,
            );
        }
    }

    /**
     * R3 : annule une commande et tous ses billets, par changement de statut uniquement.
     * Aucune ligne n'est supprimée (historique conservé).
     */
    public function cancelOrder(Order $order): void
    {
        $order->setStatus(OrderStatus::Cancelled);

        $tickets = $this->entityManager->getRepository(Ticket::class)
            ->findBy(['order' => $order]);

        foreach ($tickets as $ticket) {
            $ticket->setStatus(TicketStatus::Cancelled);
        }

        $this->entityManager->flush();
    }

    /**
     * R2 : supprime tous les holds expirés (ils ne bloquent plus la place).
     *
     * @return int nombre de holds libérés
     */
    public function releaseExpiredHolds(): int
    {
        $now = new DateTimeImmutable();

        $expired = $this->entityManager->createQueryBuilder()
            ->select('sh')
            ->from(SeatHold::class, 'sh')
            ->where('sh.expiresAt <= :now')
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();

        if ([] === $expired) {
            return 0;
        }

        $released = $this->entityManager->createQueryBuilder()
            ->delete(SeatHold::class, 'sh')
            ->where('sh.expiresAt <= :now')
            ->setParameter('now', $now)
            ->getQuery()
            ->execute();

        // ORM 3 : clear() ne accepte plus d'argument, on détache une à une
        // les lignes supprimées en DQL pour éviter des entités zombies.
        foreach ($expired as $hold) {
            $this->entityManager->detach($hold);
        }

        return $released;
    }

    /**
     * Supprime le hold expiré éventuel pour (performance, seat) — sans lui,
     * l'UNIQUE empêcherait de créer un nouveau hold sur la place.
     */
    private function purgeExpiredHoldsFor(Performance $performance, Seat $seat): void
    {
        $now = new DateTimeImmutable();

        $expired = $this->entityManager->createQueryBuilder()
            ->select('sh')
            ->from(SeatHold::class, 'sh')
            ->where('sh.performance = :performance')
            ->andWhere('sh.seat = :seat')
            ->andWhere('sh.expiresAt <= :now')
            ->setParameter('performance', $performance)
            ->setParameter('seat', $seat)
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();

        if ([] === $expired) {
            return;
        }

        $this->entityManager->createQueryBuilder()
            ->delete(SeatHold::class, 'sh')
            ->where('sh.performance = :performance')
            ->andWhere('sh.seat = :seat')
            ->andWhere('sh.expiresAt <= :now')
            ->setParameter('performance', $performance)
            ->setParameter('seat', $seat)
            ->setParameter('now', $now)
            ->getQuery()
            ->execute();

        foreach ($expired as $hold) {
            $this->entityManager->detach($hold);
        }
    }

    /**
     * Un billet "actif" occupe la place : statuts pending ou paid
     * (cancelled/refunded ne bloquent pas le check applicatif, mais l'UNIQUE
     * de la base interdit toute seconde insertion pour la même place).
     */
    private function findActiveTicket(Performance $performance, Seat $seat): ?Ticket
    {
        return $this->entityManager->createQueryBuilder()
            ->select('t')
            ->from(Ticket::class, 't')
            ->where('t.performance = :performance')
            ->andWhere('t.seat = :seat')
            ->andWhere('t.status IN (:statuses)')
            ->setParameter('performance', $performance)
            ->setParameter('seat', $seat)
            ->setParameter('statuses', [TicketStatus::Pending->value, TicketStatus::Paid->value])
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Un hold "actif" n'est pas encore expiré : il bloque les autres clients.
     */
    private function findActiveHold(Performance $performance, Seat $seat): ?SeatHold
    {
        return $this->entityManager->createQueryBuilder()
            ->select('sh')
            ->from(SeatHold::class, 'sh')
            ->where('sh.performance = :performance')
            ->andWhere('sh.seat = :seat')
            ->andWhere('sh.expiresAt > :now')
            ->setParameter('performance', $performance)
            ->setParameter('seat', $seat)
            ->setParameter('now', new DateTimeImmutable())
            ->getQuery()
            ->getOneOrNullResult();
    }

    private function assertSeatIsActive(Seat $seat): void
    {
        if (!$seat->isActive()) {
            throw new \InvalidArgumentException(
                sprintf('La place %s est inactive et ne peut pas être vendue.', $this->seatLabel($seat)),
            );
        }
    }

    private function seatLabel(Seat $seat): string
    {
        return sprintf('%s%d', $seat->getRowLabel(), $seat->getNumber());
    }
}
