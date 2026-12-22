<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\MyShelter;
use App\Repository\AdvertiserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the shelter of the account found in the JWT.
 *
 * @implements ProviderInterface<MyShelter>
 */
final class MyShelterProvider implements ProviderInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly AdvertiserRepository $advertiserRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): MyShelter
    {
        $advertiser = $this->advertiserRepository->findOneBy(['user' => $this->security->getUser()]);
        if (null === $advertiser) {
            throw new NotFoundHttpException('This account has no shelter.');
        }

        $coordinates = $advertiser->getCoordinates();

        $shelter = new MyShelter();
        $shelter->name = $advertiser->getName();
        $shelter->legalId = $advertiser->getLegalId();
        $shelter->street = $advertiser->getStreet();
        $shelter->postalCode = $advertiser->getPostalCode();
        $shelter->city = $advertiser->getCity();
        $shelter->latitude = $coordinates['latitude'];
        $shelter->longitude = $coordinates['longitude'];
        $shelter->phone = $advertiser->getPhone();
        $shelter->description = $advertiser->getDescription();
        $shelter->status = $advertiser->getStatus()->value;
        $shelter->rejectionReason = $advertiser->getRejectionReason();

        return $shelter;
    }
}
