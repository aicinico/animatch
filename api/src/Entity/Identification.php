<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * How an animal is identified.
 */
enum Identification: string
{
    case Chip = 'CHIP';
    case Tattoo = 'TATTOO';
}
