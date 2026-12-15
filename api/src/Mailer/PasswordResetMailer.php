<?php

declare(strict_types=1);

namespace App\Mailer;

use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordToken;

/**
 * Sends the e-mail with the link to choose a new password.
 */
final class PasswordResetMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        #[Autowire(env: 'FRONTEND_URL')]
        private readonly string $frontendUrl,
    ) {
    }

    public function send(User $user, ResetPasswordToken $resetToken): void
    {
        // Points to the web app page, which will send the code back to the API
        $link = $this->frontendUrl.'/nouveau-mot-de-passe?token='.$resetToken->getToken();

        $email = (new TemplatedEmail())
            ->to($user->getEmail())
            ->subject('Réinitialisez votre mot de passe')
            ->htmlTemplate('emails/reset_password.html.twig')
            ->context(['link' => $link]);

        $this->mailer->send($email);
    }
}
