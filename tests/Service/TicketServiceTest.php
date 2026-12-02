<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Event;
use App\Entity\Order;
use App\Entity\Performance;
use App\Entity\Seat;
use App\Entity\SeatHold;
use App\Entity\Tariff;
use App\Entity\Ticket;
use App\Entity\Venue;
use App\Enum\OrderStatus;
use App\Enum\TicketStatus;
use App\Exception\SeatAlreadySoldException;
use App\Service\TicketService;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Tests d'intégration des règles métier R1-R3 appliquées par TicketService.
 *
 * Base de test : SQLite en mémoire (voir .env.test et docs/TECHNIQUE.md).
 * Le schéma est créé pour chaque test via SchemaTool à partir des métadonnées
 * Doctrine : aucun recours aux fixtures de démonstration, et chaque test peut
 * s'exécuter seul.
 *
 *  R1 — une place ne se vend qu'une fois par représentation.
 *  R2 — un SeatHold expiré ne bloque plus la vente et est purgé par l'achat.
 *  R3 — annuler une commande change les statuts, sans suppression de lignes.
 */
final class TicketServiceTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private TicketService $ticketService;

    protected function setUp(): void
    {
        self::bootKernel();

        $container = self::getContainer();
        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->ticketService = $container->get(TicketService::class);

        // Base en mémoire = vierge à chaque boot du kernel : schéma propre par test.
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->createSchema(
            $this->entityManager->getMetadataFactory()->getAllMetadata(),
        );
    }

    /**
     * R1 : la même place ne peut pas être vendue deux fois pour une représentation.
     */
    public function testCannotSellSameSeatTwice(): void
    {
        $venue = $this->createVenue();
        $seat = $this->createSeat($venue, 1);
        $performance = $this->createPerformance();
        $tariff = $this->createTariff();
        $order = $this->createOrder();

        $firstTicket = $this->ticketService->purchase($performance, $seat, $tariff, $order);

        $this->assertNotNull($firstTicket->getId());
        $this->assertSame(TicketStatus::Pending, $firstTicket->getStatus());

        // La 2e vente doit échouer : expectException() interrompt le test avant
        // les vérifications en base, on capture donc l'exception manuellement.
        $caught = null;
        try {
            $this->ticketService->purchase($performance, $seat, $tariff, $order);
        } catch (SeatAlreadySoldException $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(
            SeatAlreadySoldException::class,
            $caught,
            'R1 : la seconde vente d une même place doit lever SeatAlreadySoldException.',
        );

        // Vérification en base : un seul billet, et il est actif (pending).
        $tickets = $this->entityManager->getRepository(Ticket::class)->findBy([
            'performance' => $performance,
            'seat' => $seat,
        ]);

        $this->assertCount(1, $tickets);
        $this->assertContains($tickets[0]->getStatus(), [TicketStatus::Pending, TicketStatus::Paid]);
    }

    /**
     * R2 : un hold déjà expiré ne bloque pas l'achat et est supprimé par celui-ci.
     */
    public function testExpiredHoldDoesNotBlockSale(): void
    {
        $venue = $this->createVenue();
        $seat = $this->createSeat($venue, 1);
        $performance = $this->createPerformance();
        $tariff = $this->createTariff();
        $order = $this->createOrder();

        // Hold expiré il y a 1 minute (manipulé directement en base, sans sleep()).
        $expiredHold = (new SeatHold())
            ->setPerformance($performance)
            ->setSeat($seat)
            ->setExpiresAt(new DateTimeImmutable('-1 minute'));
        $this->entityManager->persist($expiredHold);
        $this->entityManager->flush();

        $ticket = $this->ticketService->purchase($performance, $seat, $tariff, $order);

        $this->assertNotNull($ticket->getId(), 'R2 : le hold expiré ne doit pas bloquer la vente.');

        $holds = $this->entityManager->getRepository(SeatHold::class)->findBy([
            'performance' => $performance,
            'seat' => $seat,
        ]);

        $this->assertCount(0, $holds, 'R2 : le hold expiré doit être supprimé par l achat.');
    }

    /**
     * R3 : annuler une commande change les statuts (commande + billets),
     * sans supprimer aucune ligne.
     */
    public function testCancelOrderChangesStatus(): void
    {
        $venue = $this->createVenue();
        $seat1 = $this->createSeat($venue, 1);
        $seat2 = $this->createSeat($venue, 2);
        $performance = $this->createPerformance();
        $tariff = $this->createTariff();
        $order = $this->createOrder();

        $this->ticketService->purchase($performance, $seat1, $tariff, $order);
        $this->ticketService->purchase($performance, $seat2, $tariff, $order);

        $orderId = $order->getId();
        $ticketCountBefore = $this->entityManager->getRepository(Ticket::class)
            ->count(['order' => $order]);
        $this->assertSame(2, $ticketCountBefore);

        $this->ticketService->cancelOrder($order);

        // Relecture en base (clear) : on prouve la persistance, pas seulement
        // l'état de l'objet en mémoire.
        $this->entityManager->clear();

        $reloadedOrder = $this->entityManager->getRepository(Order::class)->find($orderId);

        $this->assertNotNull($reloadedOrder);
        $this->assertSame(OrderStatus::Cancelled, $reloadedOrder->getStatus());

        $tickets = $this->entityManager->getRepository(Ticket::class)
            ->findBy(['order' => $reloadedOrder]);

        $this->assertCount($ticketCountBefore, $tickets, 'R3 : aucune ligne ne doit être supprimée.');

        foreach ($tickets as $ticket) {
            $this->assertSame(TicketStatus::Cancelled, $ticket->getStatus());
        }
    }

    private function createVenue(): Venue
    {
        $venue = (new Venue())
            ->setName('Salle des tests')
            ->setAddress('1 rue du Test, 75000 Paris');

        $this->entityManager->persist($venue);
        $this->entityManager->flush();

        return $venue;
    }

    private function createSeat(Venue $venue, int $number): Seat
    {
        $seat = (new Seat())
            ->setVenue($venue)
            ->setRowLabel('A')
            ->setNumber($number);

        $this->entityManager->persist($seat);
        $this->entityManager->flush();

        return $seat;
    }

    private function createPerformance(): Performance
    {
        $event = (new Event())->setTitle('Spectacle de test');
        $performance = (new Performance())
            ->setEvent($event)
            ->setStartsAt(new DateTimeImmutable('+1 day'));

        $this->entityManager->persist($event);
        $this->entityManager->persist($performance);
        $this->entityManager->flush();

        return $performance;
    }

    private function createTariff(): Tariff
    {
        $tariff = (new Tariff())
            ->setName('Plein tarif')
            ->setPriceCents(2500);

        $this->entityManager->persist($tariff);
        $this->entityManager->flush();

        return $tariff;
    }

    private function createOrder(): Order
    {
        $order = (new Order())
            ->setReference(uniqid('ORD'))
            ->setTotalCents(2500);

        $this->entityManager->persist($order);
        $this->entityManager->flush();

        return $order;
    }
}
