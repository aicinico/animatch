<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AnimalPhoto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Finds AnimalPhoto records in the database.
 *
 * @extends ServiceEntityRepository<AnimalPhoto>
 */
class AnimalPhotoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AnimalPhoto::class);
    }
}
