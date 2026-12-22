<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Put;
use App\State\MyShelterProcessor;
use App\State\MyShelterProvider;

/**
 * The shelter of the logged-in account. No id in the URL: a shelter
 * can only read and correct its own identity card.
 */
#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/me/shelter',
            provider: MyShelterProvider::class,
        ),
        // Corrects a rejected registration and asks for a new review
        new Put(
            uriTemplate: '/me/shelter',
            status: 204,
            output: false,
            provider: MyShelterProvider::class,
            processor: MyShelterProcessor::class,
        ),
    ],
)]
final class MyShelter extends ShelterDetails
{
    // Set by the administrator: ignored when sent by the client
    #[ApiProperty(writable: false)]
    public string $status = '';

    #[ApiProperty(writable: false)]
    public ?string $rejectionReason = null;
}
