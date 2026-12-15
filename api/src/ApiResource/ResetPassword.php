<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\State\ResetPasswordProcessor;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Sets a new password with the code received by e-mail.
 */
#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/reset-password',
            status: 204,
            output: false,
            processor: ResetPasswordProcessor::class,
        ),
    ],
)]
final class ResetPassword
{
    #[Assert\NotBlank]
    public string $token = '';

    // Same rule as the registration
    #[Assert\NotBlank]
    #[Assert\Length(min: 12, max: 128)]
    public string $password = '';
}
