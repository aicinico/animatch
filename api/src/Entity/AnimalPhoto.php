<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AnimalPhotoRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * One photo of an animal. The pictures are files (see PhotoStorage):
 * the database only keeps their name.
 */
#[ORM\Entity(repositoryClass: AnimalPhotoRepository::class)]
class AnimalPhoto
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'photos')]
    #[ORM\JoinColumn(nullable: false)]
    private Animal $animal;

    // Random name shared by the two files: {name}-card.webp and {name}-thumb.webp
    #[ORM\Column(length: 32)]
    private string $name;

    public function __construct(Animal $animal, string $name)
    {
        $this->animal = $animal;
        $this->name = $name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAnimal(): Animal
    {
        return $this->animal;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
