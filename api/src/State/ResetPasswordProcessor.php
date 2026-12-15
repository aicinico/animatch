<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\ResetPassword;
use App\Entity\RefreshToken;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

/**
 * Changes the password when the code is genuine, then logs out every device.
 *
 * @implements ProcessorInterface<ResetPassword, void>
 */
final class ResetPasswordProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly ResetPasswordHelperInterface $resetPasswordHelper,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        try {
            // Finds the line in the register, checks the fingerprint and the expiry
            /** @var User $user */
            $user = $this->resetPasswordHelper->validateTokenAndFetchUser($data->token);
        } catch (ResetPasswordExceptionInterface $e) {
            throw new BadRequestHttpException($e->getReason());
        }

        // Crosses out the line: the link cannot be used twice
        $this->resetPasswordHelper->removeResetRequest($data->token);

        $user->setPassword($this->passwordHasher->hashPassword($user, $data->password));
        $this->entityManager->flush();

        // Logs out every device: all refresh tokens of this account are deleted,
        // so a thief who kept a session loses it too
        $this->entityManager->createQueryBuilder()
            ->delete(RefreshToken::class, 't')
            ->where('t.username = :email')
            ->setParameter('email', $user->getUserIdentifier())
            ->getQuery()
            ->execute();
    }
}
