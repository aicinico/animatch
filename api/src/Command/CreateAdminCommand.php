<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Entity\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * The only way to create an administrator: no public route does it.
 */
#[AsCommand(name: 'app:create-admin', description: 'Create an administrator account')]
final class CreateAdminCommand
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('E-mail of the administrator')] string $email): int
    {
        $user = new User();
        $user->setEmail($email);
        $user->setRole(UserRole::Admin);
        $user->setEmailVerified(true); // created by hand: nothing to confirm

        // Typed in the terminal without being displayed
        $password = $io->askHidden('Password (12 characters minimum)');

        // Same rules as the registration, plus "e-mail not already used"
        $violations = $this->validator->validate($user->getEmail(), [new Assert\NotBlank(), new Assert\Email()]);
        $violations->addAll($this->validator->validate($password, [new Assert\NotBlank(), new Assert\Length(min: 12, max: 128)]));
        $violations->addAll($this->validator->validate($user));

        if (!is_string($password) || count($violations) > 0) {
            foreach ($violations as $violation) {
                $io->error((string) $violation->getMessage());
            }

            return Command::FAILURE;
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success('Administrator created: '.$user->getEmail());

        return Command::SUCCESS;
    }
}
