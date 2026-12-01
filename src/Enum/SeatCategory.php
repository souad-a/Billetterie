<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Catégories de places d'une salle.
 * Restreint à l'énumération pour garantir la cohérence des données.
 * Cases conservées pour couvrir plusieurs configurations de salles ;
 * le sprint utilise orchestra, balcony et gallery (poulailler).
 */
enum SeatCategory: string
{
    case Orchestra = 'orchestra';
    case Balcony = 'balcony';
    case Box = 'box';
    case Stalls = 'stalls';
    case Gallery = 'gallery';
}
