<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Kind of advertiser. Only shelters in the POC; breeders and
 * private owners may come later (see docs/cadrage.md).
 */
enum AdvertiserType: string
{
    case Shelter = 'SHELTER';
}
