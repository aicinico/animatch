<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\AdvertiserStatus;
use App\Entity\Animal;
use App\Entity\Species;
use App\Repository\AdvertiserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Saves an animal of the logged-in shelter.
 *
 * @implements ProcessorInterface<Animal, Animal>
 */
final class MyAnimalProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly AdvertiserRepository $advertiserRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Animal
    {
        $advertiser = $this->advertiserRepository->findOneBy(['user' => $this->security->getUser()]);

        if (AdvertiserStatus::Validated !== $advertiser?->getStatus()) {
            throw new AccessDeniedHttpException('Only a validated shelter can publish animals.');
        }

        // The owner comes from the JWT, never from the client
        if ($operation instanceof Post) {
            $data->setAdvertiser($advertiser);
        }

        // A cat never keeps dog details, even when a dog is corrected into a cat
        if (Species::Dog !== $data->species) {
            $data->clearDogDetails();
        }

        $this->entityManager->persist($data);
        $this->entityManager->flush();

        return $data;
    }
}
