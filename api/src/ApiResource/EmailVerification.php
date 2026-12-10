<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\State\EmailVerificationProcessor;

/**
 * Confirms an e-mail address from the signed link sent at registration.
 * Everything is in the query string, so there is no request body.
 */
#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/verify-email',
            name: 'api_verify_email', // used to sign the link
            status: 204,              // success, nothing to send back
            input: false,
            output: false,
            processor: EmailVerificationProcessor::class,
        ),
    ],
)]
final class EmailVerification
{
}
