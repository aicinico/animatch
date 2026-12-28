<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Legal category of a dog in France (see docs/cadrage.md).
 */
enum DogCategory: string
{
    case None = 'NONE';
    case First = 'FIRST';
    case Second = 'SECOND';
}
