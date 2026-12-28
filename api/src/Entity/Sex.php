<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Sex of an animal.
 */
enum Sex: string
{
    case Male = 'MALE';
    case Female = 'FEMALE';
}
