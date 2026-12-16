<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\ApiResource\ShelterRegistration;
use App\Entity\Advertiser;
use App\Entity\User;
use App\Entity\UserRole;
use App\Mailer\EmailVerificationMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Turns a validated registration into a shelter account + its identity card.
 *
 * @implements ProcessorInterface<ShelterRegistration, void>
 */
final class ShelterRegistrationProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
        private readonly EmailVerificationMailer $emailVerificationMailer,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): void
    {
        $user = new User();
        $user->setEmail($data->email);
        $user->setRole(UserRole::Shelter); // imposed by the server

        // E-mail already used? Checked before hashing, which is slow on purpose
        $violations = $this->validator->validate($user);
        if (count($violations) > 0) {
            throw new ValidationException($violations);
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $data->password));

        // Never null here: checked by NotNull before process() is called
        assert(null !== $data->latitude && null !== $data->longitude);

        // Status is PENDING by default (see Advertiser)
        $advertiser = new Advertiser();
        $advertiser->setUser($user)
            ->setName($data->name)
            ->setLegalId($data->legalId)
            ->setStreet($data->street)
            ->setPostalCode($data->postalCode)
            ->setCity($data->city)
            ->setPhone($data->phone)
            ->setDescription($data->description)
            ->setLocation($data->latitude, $data->longitude);

        $this->entityManager->persist($user);
        $this->entityManager->persist($advertiser);
        $this->entityManager->flush(); // both rows saved together, or none
        $this->emailVerificationMailer->send($user);
    }
}
