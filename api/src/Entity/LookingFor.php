<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Species an adopter wants to see.
 */
enum LookingFor: string
{
    case Cat = 'CAT';
    case Dog = 'DOG';
    case Both = 'BOTH';
}
