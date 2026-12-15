<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\State\ForgotPasswordProcessor;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Asks for a "reset your password" link by e-mail.
 * Always answers 204, so nobody can tell whether an account exists.
 */
#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/forgot-password',
            status: 204,
            output: false,
            processor: ForgotPasswordProcessor::class,
        ),
    ],
)]
final class ForgotPassword
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email = '';
}
