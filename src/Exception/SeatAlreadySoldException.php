<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * Exception métier levée quand une place ne peut pas être tenue ou vendue :
 * déjà vendue par une autre commande, déjà réservée par un autre hold,
 * ou conflit détecté par la contrainte UNIQUE en base (concurrence).
 */
class SeatAlreadySoldException extends \RuntimeException
{
}
