<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AdopterProfile;
use App\Entity\AdvertiserStatus;
use App\Entity\Animal;
use App\Entity\AnimalStatus;
use App\Entity\LookingFor;
use App\Entity\Species;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Finds Animal records in the database.
 *
 * @extends ServiceEntityRepository<Animal>
 */
class AnimalRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Animal::class);
    }

    /**
     * Animals an adopter can be shown, closest first.
     *
     * @return list<array{0: Animal, distance: float|string}> distance in metres
     */
    public function findForAdopter(AdopterProfile $profile, int $limit): array
    {
        $query = $this->createQueryBuilder('animal')
            ->join('animal.advertiser', 'shelter')
            ->addSelect('shelter')
            ->addSelect('ST_Distance(shelter.location, ST_GeographyFromText(:home)) AS distance')
            ->where('animal.status = :available')
            ->andWhere('shelter.status = :validated')
            ->andWhere('ST_DWithin(shelter.location, ST_GeographyFromText(:home), :radius) = true')
            ->andWhere('SIZE(animal.photos) > 0') // a card needs a photo
            ->setParameter('available', AnimalStatus::Available)
            ->setParameter('validated', AdvertiserStatus::Validated)
            // Longitude first, as in Advertiser::setLocation()
            ->setParameter('home', sprintf('SRID=4326;POINT(%F %F)', $profile->getLongitude(), $profile->getLatitude()))
            ->setParameter('radius', $profile->searchRadius * 1000)
            ->orderBy('distance')
            ->addOrderBy('animal.id') // same distance: always the same order
            ->setMaxResults($limit);

        if (LookingFor::Both !== $profile->lookingFor) {
            $query->andWhere('animal.species = :species')
                ->setParameter('species', Species::from($profile->lookingFor->value));
        }

        /** @var list<array{0: Animal, distance: float|string}> $rows */
        $rows = $query->getQuery()->getResult();

        return $rows;
    }
}
