<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Kind of animal an adopter already lives with.
 */
enum Pet: string
{
    case Cat = 'CAT';
    case Dog = 'DOG';
    case Other = 'OTHER';
}
