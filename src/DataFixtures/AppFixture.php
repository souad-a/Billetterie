<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Event;
use App\Entity\Order;
use App\Entity\Performance;
use App\Entity\Seat;
use App\Entity\SeatHold;
use App\Entity\Tariff;
use App\Entity\Ticket;
use App\Entity\Venue;
use App\Enum\OrderChannel;
use App\Enum\OrderStatus;
use App\Enum\SeatCategory;
use App\Enum\TicketStatus;
use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Données de démonstration réalistes :
 * 1 salle de 400 places, 2 spectacles, 3 représentations, 3 tarifs,
 * 5 commandes (dont annulée et remboursée) et 2 réservations temporaires.
 */
final class AppFixture extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $venue = $this->createVenue($manager);
        $seats = $this->createSeats($manager, $venue);

        $events = $this->createEvents($manager);
        $performances = $this->createPerformances($manager, $events);
        $tariffs = $this->createTariffs($manager);

        $this->createOrders($manager, $seats, $performances, $tariffs);
        $this->createSeatHolds($manager, $seats, $performances);

        $manager->flush();
    }

    /**
     * Salle unique du sprint.
     */
    private function createVenue(ObjectManager $manager): Venue
    {
        $venue = (new Venue())
            ->setName('Le Grand Théâtre')
            ->setAddress('Place des Arts, Casablanca');

        $manager->persist($venue);

        return $venue;
    }

    /**
     * 400 places : 20 rangées (A-T) × 20 places.
     * A-J orchestre (200), K-P balcon (120), Q-T poulailler/gallery (80).
     *
     * @return array<string, Seat> indexées par "A1", "K5", etc.
     */
    private function createSeats(ObjectManager $manager, Venue $venue): array
    {
        $seats = [];

        foreach (range('A', 'T') as $row) {
            // Bornes de catégories : orchestre A-J, balcon K-P, poulailler Q-T
            $category = match (true) {
                $row <= 'J' => SeatCategory::Orchestra,
                $row <= 'P' => SeatCategory::Balcony,
                default => SeatCategory::Gallery,
            };

            for ($number = 1; $number <= 20; ++$number) {
                $seat = (new Seat())
                    ->setVenue($venue)
                    ->setRowLabel($row)
                    ->setNumber($number)
                    ->setCategory($category)
                    ->setActive(true);

                $manager->persist($seat);
                $seats[$row.$number] = $seat;
            }
        }

        return $seats;
    }

    /**
     * @return array<string, Event>
     */
    private function createEvents(ObjectManager $manager): array
    {
        $events = [
            'jazz' => (new Event())
                ->setTitle('Concert Jazz')
                ->setDescription('Soirée jazz avec le Trio Azur et invités surprises.'),
            'misanthrope' => (new Event())
                ->setTitle('Le Misanthrope')
                ->setDescription('Molière, mise en scène de Camille Benali.'),
        ];

        foreach ($events as $event) {
            $manager->persist($event);
        }

        return $events;
    }

    /**
     * 3 représentations : 2 pour le jazz, 1 pour la pièce.
     *
     * @return array<string, Performance>
     */
    private function createPerformances(ObjectManager $manager, array $events): array
    {
        $performances = [
            'jazz_1' => $this->createPerformance($events['jazz'], new DateTimeImmutable('2026-12-10 20:00:00')),
            'jazz_2' => $this->createPerformance($events['jazz'], new DateTimeImmutable('2026-12-17 20:00:00')),
            'misanthrope_1' => $this->createPerformance($events['misanthrope'], new DateTimeImmutable('2026-12-15 19:30:00')),
        ];

        foreach ($performances as $performance) {
            $manager->persist($performance);
        }

        return $performances;
    }

    private function createPerformance(Event $event, DateTimeImmutable $startsAt): Performance
    {
        $performance = new Performance();
        $performance->setEvent($event);
        $performance->setStartsAt($startsAt);

        return $performance;
    }

    /**
     * @return array<string, Tariff>
     */
    private function createTariffs(ObjectManager $manager): array
    {
        $tariffs = [
            'full' => $this->createTariff('Plein tarif', 25_000),
            'reduced' => $this->createTariff('Tarif réduit', 18_000),
            'group' => $this->createTariff('Tarif groupe', 15_000),
        ];

        foreach ($tariffs as $tariff) {
            $manager->persist($tariff);
        }

        return $tariffs;
    }

    private function createTariff(string $name, int $priceCents): Tariff
    {
        $tariff = new Tariff();
        $tariff->setName($name);
        $tariff->setPriceCents($priceCents);
        $tariff->setActive(true);

        return $tariff;
    }

    /**
     * 5 commandes, 13 billets : 3 payées, 1 annulée (R3), 1 remboursée.
     * unit_price_cents figé au prix du tarif au moment de la vente (R4).
     *
     * @param array<string, Seat>       $seats
     * @param array<string, Performance> $performances
     * @param array<string, Tariff>     $tariffs
     */
    private function createOrders(
        ObjectManager $manager,
        array $seats,
        array $performances,
        array $tariffs,
    ): void {
        // Commande 1 : payée en ligne, 3 places orchestre jazz du 10/12
        $order1 = $this->createOrder('CMD-2601A', OrderStatus::Paid, OrderChannel::Online, 75_000);
        $this->addTicket($manager, $order1, $performances['jazz_1'], $seats['A1'], $tariffs['full']);
        $this->addTicket($manager, $order1, $performances['jazz_1'], $seats['A2'], $tariffs['full']);
        $this->addTicket($manager, $order1, $performances['jazz_1'], $seats['A3'], $tariffs['full']);

        // Commande 2 : payée au guichet, 2 places pour Le Misanthrope
        $order2 = $this->createOrder('CMD-2602B', OrderStatus::Paid, OrderChannel::BoxOffice, 36_000);
        $this->addTicket($manager, $order2, $performances['misanthrope_1'], $seats['A1'], $tariffs['reduced']);
        $this->addTicket($manager, $order2, $performances['misanthrope_1'], $seats['A2'], $tariffs['reduced']);

        // Commande 3 : payée en ligne, 4 places balcon groupe, jazz du 17/12
        $order3 = $this->createOrder('CMD-2603C', OrderStatus::Paid, OrderChannel::Online, 60_000);
        $this->addTicket($manager, $order3, $performances['jazz_2'], $seats['K1'], $tariffs['group']);
        $this->addTicket($manager, $order3, $performances['jazz_2'], $seats['K2'], $tariffs['group']);
        $this->addTicket($manager, $order3, $performances['jazz_2'], $seats['K3'], $tariffs['group']);
        $this->addTicket($manager, $order3, $performances['jazz_2'], $seats['K4'], $tariffs['group']);

        // Commande 4 : annulée — billets en cancelled, jamais supprimés (R3)
        $order4 = $this->createOrder('CMD-2604D', OrderStatus::Cancelled, OrderChannel::Online, 50_000);
        $this->addTicket($manager, $order4, $performances['jazz_1'], $seats['B1'], $tariffs['full'], TicketStatus::Cancelled);
        $this->addTicket($manager, $order4, $performances['jazz_1'], $seats['B2'], $tariffs['full'], TicketStatus::Cancelled);

        // Commande 5 : remboursée — billets en refunded
        $order5 = $this->createOrder('CMD-2605E', OrderStatus::Refunded, OrderChannel::Online, 36_000);
        $this->addTicket($manager, $order5, $performances['misanthrope_1'], $seats['B1'], $tariffs['reduced'], TicketStatus::Refunded);
        $this->addTicket($manager, $order5, $performances['misanthrope_1'], $seats['B2'], $tariffs['reduced'], TicketStatus::Refunded);

        foreach ([$order1, $order2, $order3, $order4, $order5] as $order) {
            $manager->persist($order);
        }
    }

    private function createOrder(
        string $reference,
        OrderStatus $status,
        OrderChannel $channel,
        int $totalCents,
    ): Order {
        $order = new Order();
        $order->setReference($reference);
        $order->setStatus($status);
        $order->setChannel($channel);
        $order->setTotalCents($totalCents);

        return $order;
    }

    private function addTicket(
        ObjectManager $manager,
        Order $order,
        Performance $performance,
        Seat $seat,
        Tariff $tariff,
        ?TicketStatus $status = null,
    ): void {
        $ticket = new Ticket();
        $ticket->setOrder($order);
        $ticket->setPerformance($performance);
        $ticket->setSeat($seat);
        $ticket->setTariff($tariff);
        // Prix figé au moment de la vente (R4) : on recopie le prix du tarif
        $ticket->setUnitPriceCents($tariff->getPriceCents());
        $ticket->setStatus($status ?? TicketStatus::Paid);

        $manager->persist($ticket);
    }

    /**
     * 2 réservations temporaires (R2) :
     * - une expirée qui ne bloque plus la place ;
     * - une active qui réserve encore la place.
     *
     * @param array<string, Seat>        $seats
     * @param array<string, Performance> $performances
     */
    private function createSeatHolds(ObjectManager $manager, array $seats, array $performances): void
    {
        $expiredHold = new SeatHold();
        $expiredHold->setPerformance($performances['jazz_1']);
        $expiredHold->setSeat($seats['C1']);
        $expiredHold->setExpiresAt(new DateTimeImmutable('-1 day'));

        $activeHold = new SeatHold();
        $activeHold->setPerformance($performances['jazz_2']);
        $activeHold->setSeat($seats['C5']);
        $activeHold->setExpiresAt(new DateTimeImmutable('+15 minutes'));

        $manager->persist($expiredHold);
        $manager->persist($activeHold);
    }
}
