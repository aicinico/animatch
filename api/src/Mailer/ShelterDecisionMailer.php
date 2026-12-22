<?php

declare(strict_types=1);

namespace App\Mailer;

use App\Entity\Advertiser;
use App\Entity\AdvertiserStatus;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;

/**
 * Tells a shelter that the administrator validated or rejected it.
 */
final class ShelterDecisionMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
    ) {
    }

    public function send(Advertiser $advertiser): void
    {
        $isValidated = AdvertiserStatus::Validated === $advertiser->getStatus();

        $email = (new TemplatedEmail())
            ->to($advertiser->getUser()->getEmail())
            ->subject($isValidated ? 'Votre refuge est validé' : 'Votre inscription est refusée')
            ->htmlTemplate('emails/shelter_decision.html.twig')
            ->context([
                'name' => $advertiser->getName(),
                'isValidated' => $isValidated,
                'reason' => $advertiser->getRejectionReason(),
            ]);

        $this->mailer->send($email);
    }
}
