<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Advertiser;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Finds Advertiser records (shelters) in the database.
 *
 * @extends ServiceEntityRepository<Advertiser>
 */
class AdvertiserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Advertiser::class);
    }
}
