<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\MyShelter;
use App\Entity\AdvertiserStatus;
use App\Repository\AdvertiserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Saves the corrected identity card and puts the shelter back in the queue.
 *
 * @implements ProcessorInterface<MyShelter, void>
 */
final class MyShelterProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly AdvertiserRepository $advertiserRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        $advertiser = $this->advertiserRepository->findOneBy(['user' => $this->security->getUser()]);

        // Only a rejected shelter can ask for a new review
        if (AdvertiserStatus::Rejected !== $advertiser?->getStatus()) {
            throw new ConflictHttpException('Only a rejected shelter can be corrected.');
        }

        $data->copyTo($advertiser);
        $advertiser->setStatus(AdvertiserStatus::Pending);
        $advertiser->setRejectionReason(null);
        $this->entityManager->flush();
    }
}
