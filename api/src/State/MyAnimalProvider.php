<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Animal;
use App\Repository\AdvertiserRepository;
use App\Repository\AnimalRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Reads the animals of the logged-in shelter, never those of another one.
 *
 * @implements ProviderInterface<Animal>
 */
final class MyAnimalProvider implements ProviderInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly AdvertiserRepository $advertiserRepository,
        private readonly AnimalRepository $animalRepository,
    ) {
    }

    /**
     * @return list<Animal>|Animal|null
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|Animal|null
    {
        $advertiser = $this->advertiserRepository->findOneBy(['user' => $this->security->getUser()]);

        if ($operation instanceof CollectionOperationInterface) {
            return $this->animalRepository->findBy(['advertiser' => $advertiser], ['id' => 'DESC']);
        }

        // Someone else's animal gives null -> 404
        return $this->animalRepository->findOneBy(['id' => $uriVariables['id'], 'advertiser' => $advertiser]);
    }
}
