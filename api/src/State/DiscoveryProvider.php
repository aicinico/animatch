<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\DiscoveredAnimal;
use App\Entity\Animal;
use App\Repository\AdopterProfileRepository;
use App\Repository\AnimalRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Finds the animals to show to the logged-in adopter.
 *
 * @implements ProviderInterface<DiscoveredAnimal>
 */
final class DiscoveryProvider implements ProviderInterface
{
    private const LIMIT = 20;

    public function __construct(
        private readonly Security $security,
        private readonly AdopterProfileRepository $profileRepository,
        private readonly AnimalRepository $animalRepository,
    ) {
    }

    /**
     * @return list<DiscoveredAnimal>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $profile = $this->profileRepository->findOneBy(['user' => $this->security->getUser()]);

        // No profile, or one saved before the location existed
        if (null === $profile?->getLatitude() || null === $profile->getLongitude()) {
            throw new ConflictHttpException('Fill in the profile first.');
        }

        $animals = [];
        foreach ($this->animalRepository->findForAdopter($profile, self::LIMIT) as $row) {
            $animals[] = $this->toDiscoveredAnimal($row[0], (float) $row['distance']);
        }

        return $animals;
    }

    private function toDiscoveredAnimal(Animal $animal, float $metres): DiscoveredAnimal
    {
        $shelter = $animal->getAdvertiser();

        $discovered = new DiscoveredAnimal();
        $discovered->id = (int) $animal->getId();
        $discovered->name = $animal->name;
        $discovered->species = $animal->species;
        $discovered->sex = $animal->sex;
        $discovered->birthDate = $animal->birthDate;
        $discovered->birthDateApproximate = $animal->birthDateApproximate;
        $discovered->breed = $animal->breed;
        $discovered->description = $animal->description;
        $discovered->photos = $animal->getPhotos();
        $discovered->shelterName = $shelter->getName();
        $discovered->city = $shelter->getCity();
        $discovered->distance = (int) round($metres / 1000);

        return $discovered;
    }
}
