<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Statuts d'une commande. Aucune suppression physique : on change le statut.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
}
