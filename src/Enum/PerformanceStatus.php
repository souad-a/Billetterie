<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Statuts possibles d'une représentation (performance).
 */
enum PerformanceStatus: string
{
    case Scheduled = 'scheduled';
    case Cancelled = 'cancelled';
}
