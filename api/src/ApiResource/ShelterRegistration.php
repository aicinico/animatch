<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\State\ShelterRegistrationProcessor;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Data accepted to register a shelter: the account, plus its identity card
 * (inherited from ShelterDetails).
 * No "role" or "status" field: the server imposes ROLE_SHELTER and PENDING.
 */
#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/register/shelter',
            status: 201,
            output: false,
            processor: ShelterRegistrationProcessor::class,
        ),
    ],
)]
final class ShelterRegistration extends ShelterDetails
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email = '';

    // 128 max: enough for password managers, protects the slow hashing
    #[Assert\NotBlank]
    #[Assert\Length(min: 12, max: 128)]
    public string $password = '';
}
