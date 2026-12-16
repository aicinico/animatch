<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\State\ShelterRegistrationProcessor;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Data accepted to register a shelter: the account and its identity card.
 * No "role" or "status" field: the server imposes ROLE_SHELTER and PENDING.
 */
#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/register/shelter',
            status: 201,
            output: false,
            processor: ShelterRegistrationProcessor::class,
        ),
    ],
)]
final class ShelterRegistration
{
    // --- Account ---

    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email = '';

    // 128 max: enough for password managers, protects the slow hashing
    #[Assert\NotBlank]
    #[Assert\Length(min: 12, max: 128)]
    public string $password = '';

    // --- Shelter ---

    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $name = '';

    // SIRET: 14 digits. RNA: "W" followed by 9 digits.
    #[Assert\NotBlank]
    #[Assert\Regex(
        pattern: '/^(\d{14}|W\d{9})$/',
        message: 'Saisissez un SIRET (14 chiffres) ou un RNA (W suivi de 9 chiffres), sans espace.',
    )]
    public string $legalId = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $street = '';

    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^\d{5}$/', message: 'Le code postal doit contenir 5 chiffres.')]
    public string $postalCode = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $city = '';

    // GPS point of the address, given by the IGN suggestion picked on screen.
    // Bounds: mainland France and Corsica.
    #[Assert\NotNull(message: 'Choisissez votre adresse dans la liste proposée.')]
    #[Assert\Range(min: 41, max: 51.5, notInRangeMessage: 'Cette adresse n\'est pas en France métropolitaine.')]
    public ?float $latitude = null;

    #[Assert\NotNull(message: 'Choisissez votre adresse dans la liste proposée.')]
    #[Assert\Range(min: -5.5, max: 10, notInRangeMessage: 'Cette adresse n\'est pas en France métropolitaine.')]
    public ?float $longitude = null;

    // French number: 10 digits starting with 0
    #[Assert\NotBlank]
    #[Assert\Regex(
        pattern: '/^0\d{9}$/',
        message: 'Le téléphone doit contenir 10 chiffres, sans espace.',
    )]
    public string $phone = '';

    #[Assert\Length(max: 2000)]
    public ?string $description = null;
}
