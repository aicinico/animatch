<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Kind of home an adopter lives in.
 */
enum HousingType: string
{
    case Apartment = 'APARTMENT';
    case House = 'HOUSE';
}
