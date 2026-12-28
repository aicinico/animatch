<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Where the animal stands in its adoption (see docs/cadrage.md).
 */
enum AnimalStatus: string
{
    case Available = 'AVAILABLE';
    case Reserved = 'RESERVED';
    case Adopted = 'ADOPTED';
}
