<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * How long the animal would stay alone each day.
 */
enum AbsenceTime: string
{
    case Under4Hours = 'UNDER_4H';
    case From4To6Hours = 'FROM_4H_TO_6H';
    case From6To8Hours = 'FROM_6H_TO_8H';
    case Over8Hours = 'OVER_8H';
}
