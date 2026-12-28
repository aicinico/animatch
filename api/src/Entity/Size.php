<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Size of a dog.
 */
enum Size: string
{
    case Small = 'SMALL';
    case Medium = 'MEDIUM';
    case Large = 'LARGE';
}
