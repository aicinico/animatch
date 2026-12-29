<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\AnimalRepository;
use App\State\MyAnimalProcessor;
use App\State\MyAnimalProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * An animal to adopt, published by a shelter.
 *
 * Every public property is readable and writable through the API.
 */
#[ORM\Entity(repositoryClass: AnimalRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/me/animals'),
        new Post(uriTemplate: '/me/animals', processor: MyAnimalProcessor::class),
        new Get(uriTemplate: '/me/animals/{id}', requirements: ['id' => '\d+']),
        new Patch(uriTemplate: '/me/animals/{id}', requirements: ['id' => '\d+'], processor: MyAnimalProcessor::class),
    ],
    provider: MyAnimalProvider::class,
    security: "is_granted('ROLE_SHELTER')",
    paginationEnabled: false,
    // An unknown value (species: "BIRD") gives a 422 on the field, not a 400
    collectDenormalizationErrors: true,
)]
class Animal
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Set by the server: never read from or sent to the client
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[ApiProperty(readable: false, writable: false)]
    private Advertiser $advertiser;

    #[ORM\Column(enumType: AnimalStatus::class)]
    #[ApiProperty(writable: false)]
    private AnimalStatus $status = AnimalStatus::Available;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Indiquez le nom.')]
    #[Assert\Length(max: 100)]
    public string $name;

    #[ORM\Column(enumType: Species::class)]
    #[Assert\NotNull(message: "Choisissez l'espèce.")]
    public Species $species;

    #[ORM\Column(enumType: Sex::class)]
    #[Assert\NotNull(message: 'Choisissez le sexe.')]
    public Sex $sex;

    // The age is computed from this date, never stored
    #[ORM\Column(type: 'date_immutable')]
    #[Assert\NotNull(message: 'Indiquez la date de naissance.')]
    #[Assert\LessThanOrEqual('today', message: 'La date est dans le futur.')]
    #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
    public \DateTimeImmutable $birthDate;

    #[ORM\Column]
    public bool $birthDateApproximate = false;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: "Indiquez la race ou l'apparence.")]
    #[Assert\Length(max: 100)]
    public string $breed;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: "Décrivez l'animal.")]
    #[Assert\Length(max: 2000)]
    public string $description;

    #[ORM\Column]
    public bool $sterilized = false;

    #[ORM\Column]
    public bool $vaccinated = false;

    // null = not identified
    #[ORM\Column(nullable: true, enumType: Identification::class)]
    public ?Identification $identification = null;

    // null = the shelter does not know
    #[ORM\Column(nullable: true)]
    public ?bool $goodWithCats = null;

    #[ORM\Column(nullable: true)]
    public ?bool $goodWithDogs = null;

    #[ORM\Column(nullable: true)]
    public ?bool $goodWithChildren = null;

    // Health, indoor only...
    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 1000)]
    public ?string $specialNeeds = null;

    // In whole euros
    #[ORM\Column]
    #[Assert\NotNull(message: "Indiquez les frais d'adoption.")]
    #[Assert\Range(min: 0, max: 2000)]
    public int $adoptionFee;

    // Free text, e.g. "en famille d'accueil vers Lyon 7e"
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    public ?string $fosterCare = null;

    // Dogs only, down to $dogCategory: always null for a cat
    #[ORM\Column(nullable: true, enumType: Size::class)]
    public ?Size $size = null;

    #[ORM\Column(nullable: true, enumType: EnergyLevel::class)]
    public ?EnergyLevel $energyLevel = null;

    // For these four, null = the shelter does not know
    #[ORM\Column(nullable: true)]
    public ?bool $houseTrained = null;

    #[ORM\Column(nullable: true)]
    public ?bool $goodRecall = null;

    #[ORM\Column(nullable: true)]
    public ?bool $walksOnLeash = null;

    #[ORM\Column(nullable: true)]
    public ?bool $canStayAlone = null;

    #[ORM\Column(nullable: true, enumType: DogCategory::class)]
    public ?DogCategory $dogCategory = null;

    // Screening criteria, down to $maxAbsence: an application that breaks one
    // is rejected automatically

    // None = no requirement
    #[ORM\Column(enumType: OutdoorSpace::class, options: ['default' => 'NONE'])]
    public OutdoorSpace $requiredOutdoor = OutdoorSpace::None;

    // null = both are accepted
    #[ORM\Column(nullable: true, enumType: HousingType::class)]
    public ?HousingType $requiredHousing = null;

    #[ORM\Column(options: ['default' => false])]
    public bool $rejectChildren = false;

    #[ORM\Column(options: ['default' => false])]
    public bool $rejectCats = false;

    #[ORM\Column(options: ['default' => false])]
    public bool $rejectDogs = false;

    // Dogs only. null = no limit
    #[ORM\Column(nullable: true, enumType: AbsenceTime::class)]
    public ?AbsenceTime $maxAbsence = null;

    /**
     * Oldest first: the first one is the main photo.
     *
     * @var Collection<int, AnimalPhoto>
     */
    #[ORM\OneToMany(targetEntity: AnimalPhoto::class, mappedBy: 'animal')]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $photos;

    public function __construct()
    {
        $this->photos = new ArrayCollection();
    }

    #[Assert\Callback]
    public function validateDogDetails(ExecutionContextInterface $context): void
    {
        // isset: the species may be missing from the request
        if (!isset($this->species) || Species::Dog !== $this->species) {
            return;
        }

        if (null === $this->size) {
            $context->buildViolation('Choisissez le gabarit.')->atPath('size')->addViolation();
        }
        if (null === $this->energyLevel) {
            $context->buildViolation("Choisissez le niveau d'énergie.")->atPath('energyLevel')->addViolation();
        }
        if (null === $this->dogCategory) {
            $context->buildViolation('Choisissez la catégorie.')->atPath('dogCategory')->addViolation();
        }
    }

    public function clearDogDetails(): void
    {
        $this->size = null;
        $this->energyLevel = null;
        $this->houseTrained = null;
        $this->goodRecall = null;
        $this->walksOnLeash = null;
        $this->canStayAlone = null;
        $this->dogCategory = null;
        $this->maxAbsence = null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAdvertiser(): Advertiser
    {
        return $this->advertiser;
    }

    public function setAdvertiser(Advertiser $advertiser): static
    {
        $this->advertiser = $advertiser;

        return $this;
    }

    public function getStatus(): AnimalStatus
    {
        return $this->status;
    }

    /**
     * Read only: photos are added and removed by AnimalPhotoController.
     *
     * @return list<array{id: int|null, thumbUrl: string, cardUrl: string}>
     */
    public function getPhotos(): array
    {
        return array_values($this->photos->map(static fn (AnimalPhoto $photo): array => [
            'id' => $photo->getId(),
            'thumbUrl' => "/uploads/{$photo->getName()}-thumb.webp",
            'cardUrl' => "/uploads/{$photo->getName()}-card.webp",
        ])->toArray());
    }
}
