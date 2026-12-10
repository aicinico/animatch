<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

/**
 * Marks the account as verified when the link is genuine and not expired.
 *
 * @implements ProcessorInterface<null, void>
 */
final class EmailVerificationProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly VerifyEmailHelperInterface $verifyEmailHelper,
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        /** @var Request $request always set for an HTTP operation */
        $request = $context['request'];

        // Missing or unknown id: same answer as a forged link, reveals nothing
        $user = $this->userRepository->find($request->query->getInt('id'));
        if (null === $user) {
            throw new BadRequestHttpException('Invalid verification link.');
        }

        // Checks the seal, the expiry date and that the e-mail did not change
        try {
            $this->verifyEmailHelper->validateEmailConfirmationFromRequest(
                $request,
                (string) $user->getId(),
                $user->getEmail(),
            );
        } catch (VerifyEmailExceptionInterface $e) {
            throw new BadRequestHttpException($e->getReason());
        }

        $user->setEmailVerified(true);
        $this->entityManager->flush(); // saves the change in the database
    }
}
