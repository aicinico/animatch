<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Validation status, set by the administrator.
 */
enum AdvertiserStatus: string
{
    case Pending = 'PENDING';
    case Validated = 'VALIDATED';
    case Rejected = 'REJECTED';
}
