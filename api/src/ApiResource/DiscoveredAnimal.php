<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\Entity\Sex;
use App\Entity\Species;
use App\State\DiscoveryProvider;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;

/**
 * An animal as shown to an adopter: never the screening criteria.
 */
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/me/discovery',
            security: "is_granted('ROLE_ADOPTER')",
            provider: DiscoveryProvider::class,
            paginationEnabled: false,
        ),
    ],
)]
final class DiscoveredAnimal
{
    public int $id;

    public string $name;

    public Species $species;

    public Sex $sex;

    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    public \DateTimeImmutable $birthDate;

    public bool $birthDateApproximate;

    public string $breed;

    public string $description;

    /** @var list<array{id: int|null, thumbUrl: string, cardUrl: string}> */
    public array $photos;

    public string $shelterName;

    public string $city;

    // In kilometres, from the adopter to the shelter
    public int $distance;
}
