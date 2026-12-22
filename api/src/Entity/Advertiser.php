<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AdvertiserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Identity card of an advertiser (a shelter in the POC),
 * linked to the account used to log in.
 */
#[ORM\Entity(repositoryClass: AdvertiserRepository::class)]
class Advertiser
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // The account used to log in. One account = one advertiser.
    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    private User $user;

    #[ORM\Column(enumType: AdvertiserType::class)]
    private AdvertiserType $type = AdvertiserType::Shelter;

    #[ORM\Column(length: 255)]
    private string $name;

    // SIRET (14 digits) or RNA ("W" + 9 digits)
    #[ORM\Column(length: 14)]
    private string $legalId;

    #[ORM\Column(length: 255)]
    private string $street;

    #[ORM\Column(length: 5)]
    private string $postalCode;

    #[ORM\Column(length: 255)]
    private string $city;

    #[ORM\Column(length: 20)]
    private string $phone;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    // Point on Earth (WGS 84, the GPS system), used for distance searches.
    // Stored as text: "SRID=4326;POINT(longitude latitude)"
    #[ORM\Column(type: 'geography', options: ['geometry_type' => 'POINT', 'srid' => 4326])]
    private string $location;

    #[ORM\Column(enumType: AdvertiserStatus::class)]
    private AdvertiserStatus $status = AdvertiserStatus::Pending;

    // Only filled when the administrator rejects the registration
    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Expression(
        'this.getStatus().value !== "REJECTED" or value',
        message: 'Indiquez le motif du refus.',
    )]
    private ?string $rejectionReason = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getType(): AdvertiserType
    {
        return $this->type;
    }

    public function setType(AdvertiserType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getLegalId(): string
    {
        return $this->legalId;
    }

    public function setLegalId(string $legalId): static
    {
        $this->legalId = $legalId;

        return $this;
    }

    public function getStreet(): string
    {
        return $this->street;
    }

    public function setStreet(string $street): static
    {
        $this->street = $street;

        return $this;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function setPostalCode(string $postalCode): static
    {
        $this->postalCode = $postalCode;

        return $this;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function setLocation(float $latitude, float $longitude): static
    {
        // PostGIS expects longitude first (x), then latitude (y)
        $this->location = sprintf('SRID=4326;POINT(%F %F)', $longitude, $latitude);

        return $this;
    }

    /**
     * Reads the point back: the reverse of setLocation().
     *
     * @return array{latitude: float, longitude: float}
     */
    public function getCoordinates(): array
    {
        if (1 !== preg_match('/POINT\(([-\d.]+) ([-\d.]+)\)/', $this->location, $matches)) {
            throw new \LogicException('Unexpected location format: '.$this->location);
        }

        return ['latitude' => (float) $matches[2], 'longitude' => (float) $matches[1]];
    }

    public function getStatus(): AdvertiserStatus
    {
        return $this->status;
    }

    public function setStatus(AdvertiserStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getRejectionReason(): ?string
    {
        return $this->rejectionReason;
    }

    public function setRejectionReason(?string $rejectionReason): static
    {
        $this->rejectionReason = $rejectionReason;

        return $this;
    }
}
