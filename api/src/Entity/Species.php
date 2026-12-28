<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Species accepted on the platform.
 */
enum Species: string
{
    case Cat = 'CAT';
    case Dog = 'DOG';
}
