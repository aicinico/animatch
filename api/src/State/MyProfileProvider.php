<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\State\ProviderInterface;
use App\Entity\AdopterProfile;
use App\Entity\User;
use App\Repository\AdopterProfileRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Reads the profile of the account found in the JWT.
 *
 * @implements ProviderInterface<AdopterProfile>
 */
final class MyProfileProvider implements ProviderInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly AdopterProfileRepository $profileRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?AdopterProfile
    {
        $user = $this->security->getUser();
        $profile = $this->profileRepository->findOneBy(['user' => $user]);

        // First save: start from an empty profile, which PATCH then fills
        if (null === $profile && $operation instanceof Patch && $user instanceof User) {
            return new AdopterProfile($user);
        }

        // Not filled in yet: null -> 404
        return $profile;
    }
}
