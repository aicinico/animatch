<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use App\Repository\AdopterProfileRepository;
use App\State\MyProfileProvider;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * What an adopter says about their home, compared with the screening criteria
 * of an animal.
 *
 * Every public property is readable and writable through the API.
 */
#[ORM\Entity(repositoryClass: AdopterProfileRepository::class)]
#[ApiResource(
    operations: [
        new Get(uriTemplate: '/me/profile'),
        // Creates the profile the first time, then updates it.
        // read: without an id in the URL, API Platform would skip the provider
        new Patch(uriTemplate: '/me/profile', read: true),
    ],
    provider: MyProfileProvider::class,
    security: "is_granted('ROLE_ADOPTER')",
    // An unknown value (housing: "CASTLE") gives a 422 on the field, not a 400
    collectDenormalizationErrors: true,
)]
class AdopterProfile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Set by the server: never read from or sent to the client
    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    #[ApiProperty(readable: false, writable: false)]
    private User $user;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Indiquez votre prénom.')]
    #[Assert\Length(max: 50)]
    public string $firstName;

    // A simple confirmation: the date of birth is not collected
    #[ORM\Column]
    #[Assert\IsTrue(message: 'Vous devez être majeur pour adopter.')]
    public bool $adult = false;

    #[ORM\Column(enumType: LookingFor::class)]
    #[Assert\NotNull(message: "Choisissez l'espèce recherchée.")]
    public LookingFor $lookingFor;

    #[ORM\Column(enumType: HousingType::class)]
    #[Assert\NotNull(message: 'Choisissez votre type de logement.')]
    public HousingType $housing;

    #[ORM\Column(enumType: OutdoorSpace::class)]
    #[Assert\NotNull(message: 'Indiquez votre extérieur.')]
    public OutdoorSpace $outdoor;

    // No default value: the adopter must answer
    #[ORM\Column]
    #[Assert\NotNull(message: 'Indiquez si des enfants vivent chez vous.')]
    public bool $hasChildren;

    /**
     * Empty list = no pets. No default value: the adopter must answer.
     *
     * @var array<Pet>
     */
    #[ORM\Column(type: 'json', enumType: Pet::class)]
    #[Assert\NotNull(message: 'Indiquez les animaux déjà présents.')]
    // PHPStan does not know that Doctrine can store a list of enums as JSON
    public array $pets; // @phpstan-ignore doctrine.enumType

    // Required when looking for a dog, optional otherwise
    #[ORM\Column(nullable: true, enumType: AbsenceTime::class)]
    public ?AbsenceTime $dailyAbsence = null;

    // Where the search starts. Empty only in the profiles saved before
    // the location existed: the API always asks for it
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\NotBlank(message: 'Choisissez un lieu dans la liste proposée.')]
    #[Assert\Length(max: 100)]
    public ?string $city = null;

    // Bounds: mainland France and Corsica, as for a shelter
    #[ORM\Column(nullable: true)]
    #[Assert\NotNull(message: 'Choisissez un lieu dans la liste proposée.')]
    #[Assert\Range(min: 41, max: 51.5, notInRangeMessage: "Ce lieu n'est pas en France métropolitaine.")]
    private ?float $latitude = null;

    #[ORM\Column(nullable: true)]
    #[Assert\NotNull(message: 'Choisissez un lieu dans la liste proposée.')]
    #[Assert\Range(min: -5.5, max: 10, notInRangeMessage: "Ce lieu n'est pas en France métropolitaine.")]
    private ?float $longitude = null;

    // In kilometres
    #[ORM\Column(options: ['default' => 50])]
    #[Assert\Range(min: 1, max: 200)]
    public int $searchRadius = 50;

    // Optional, down to $photoName: they raise the completeness
    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 500)]
    public ?string $experience = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 1000)]
    public ?string $introduction = null;

    // Changed by ProfilePhotoController only. The API gives the URLs (getPhoto)
    #[ORM\Column(length: 32, nullable: true)]
    #[ApiProperty(readable: false, writable: false)]
    private ?string $photoName = null;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    #[Assert\Callback]
    public function validateDailyAbsence(ExecutionContextInterface $context): void
    {
        // isset: the species may be missing from the request
        if (isset($this->lookingFor) && LookingFor::Cat !== $this->lookingFor && null === $this->dailyAbsence) {
            $context->buildViolation("Indiquez votre temps d'absence.")->atPath('dailyAbsence')->addViolation();
        }
    }

    /**
     * Percentage shown to the adopter, then to the shelters. Never stored.
     */
    public function getCompleteness(): int
    {
        $completeness = 60; // the required fields are always filled in

        if (null !== $this->photoName) {
            $completeness += 20;
        }
        if ('' !== trim($this->experience ?? '')) {
            $completeness += 10;
        }
        if ('' !== trim($this->introduction ?? '')) {
            $completeness += 10;
        }

        return $completeness;
    }

    /**
     * @return array{thumbUrl: string, cardUrl: string}|null
     */
    public function getPhoto(): ?array
    {
        return null === $this->photoName ? null : [
            'thumbUrl' => "/uploads/{$this->photoName}-thumb.webp",
            'cardUrl' => "/uploads/{$this->photoName}-card.webp",
        ];
    }

    public function getPhotoName(): ?string
    {
        return $this->photoName;
    }

    public function setPhotoName(?string $photoName): static
    {
        $this->photoName = $photoName;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    // Rounded to about 1 km: the exact home is never stored
    public function setLatitude(?float $latitude): static
    {
        $this->latitude = null === $latitude ? null : round($latitude, 2);

        return $this;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): static
    {
        $this->longitude = null === $longitude ? null : round($longitude, 2);

        return $this;
    }
}
