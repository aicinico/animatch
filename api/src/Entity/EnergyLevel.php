<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * How much exercise a dog needs.
 */
enum EnergyLevel: string
{
    case Low = 'LOW';
    case Medium = 'MEDIUM';
    case High = 'HIGH';
}
