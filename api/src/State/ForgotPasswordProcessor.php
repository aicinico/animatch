<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\ForgotPassword;
use App\Mailer\PasswordResetMailer;
use App\Repository\UserRepository;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

/**
 * Sends the reset link when the account exists. Unknown e-mail or link
 * asked less than an hour ago: nothing is sent, but the answer is the same.
 *
 * @implements ProcessorInterface<ForgotPassword, void>
 */
final class ForgotPasswordProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly ResetPasswordHelperInterface $resetPasswordHelper,
        private readonly PasswordResetMailer $passwordResetMailer,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        // Same lookup as the login: the e-mail is normalized first
        $user = $this->userRepository->loadUserByIdentifier($data->email);
        if (null === $user) {
            return; // unknown e-mail: same answer, nothing sent
        }

        try {
            // Creates the code and saves its fingerprint in the register
            $resetToken = $this->resetPasswordHelper->generateResetToken($user);
        } catch (ResetPasswordExceptionInterface) {
            return; // already asked less than an hour ago: same answer
        }

        $this->passwordResetMailer->send($user, $resetToken);
    }
}
