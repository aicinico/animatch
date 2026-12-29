<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Outdoor space of a home, from the least to the most demanding.
 */
enum OutdoorSpace: string
{
    case None = 'NONE';
    case Balcony = 'BALCONY';
    case Garden = 'GARDEN';
}
