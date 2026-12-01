<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Statuts d'un billet. Aucune suppression physique : on change le statut.
 * Le billet est annulé/remboursé, jamais effacé (règle R3).
 */
enum TicketStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
}
