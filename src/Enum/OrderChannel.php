<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Canal d'origine d'une commande : vente en ligne ou guichet.
 */
enum OrderChannel: string
{
    case Online = 'online';
    case BoxOffice = 'box_office';
}
