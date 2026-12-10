<?php

declare(strict_types=1);

namespace App\Mailer;

use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

/**
 * Sends the e-mail with the signed link that confirms the address.
 */
final class EmailVerificationMailer
{
    public function __construct(
        private readonly VerifyEmailHelperInterface $verifyEmailHelper,
        private readonly MailerInterface $mailer,
        #[Autowire(env: 'FRONTEND_URL')]
        private readonly string $frontendUrl,
    ) {
    }

    public function send(User $user): void
    {
        $userId = (string) $user->getId();

        // Builds the signed link of the API route "POST /api/verify-email"
        $signature = $this->verifyEmailHelper->generateSignature(
            'api_verify_email',
            $userId,
            $user->getEmail(),
            ['id' => $userId],
        );

        // Keeps the signed part (after "?") and points it to the web app page
        $query = parse_url($signature->getSignedUrl(), \PHP_URL_QUERY);
        $link = $this->frontendUrl.'/verifier-email?'.$query;

        $email = (new TemplatedEmail())
            ->to($user->getEmail())
            ->subject('Confirmez votre adresse e-mail')
            ->htmlTemplate('emails/verify_email.html.twig')
            ->context(['link' => $link]);

        $this->mailer->send($email);
    }
}
