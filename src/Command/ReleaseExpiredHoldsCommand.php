<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\TicketService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Libère les places dont la réservation temporaire (SeatHold) a expiré (R2).
 * À planifier (cron) ou à lancer manuellement :
 *   php bin/console app:release-expired-holds
 */
#[AsCommand(
    name: 'app:release-expired-holds',
    description: 'Supprime les SeatHold expirés pour libérer les places (règle R2)',
)]
final class ReleaseExpiredHoldsCommand extends Command
{
    public function __construct(
        private readonly TicketService $ticketService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $released = $this->ticketService->releaseExpiredHolds();

        $io->success(sprintf(
            '%d réservation(s) expirée(s) libérée(s).',
            $released,
        ));

        return Command::SUCCESS;
    }
}
