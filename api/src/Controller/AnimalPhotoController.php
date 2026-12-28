<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AdvertiserStatus;
use App\Entity\Animal;
use App\Entity\AnimalPhoto;
use App\Repository\AdvertiserRepository;
use App\Repository\AnimalPhotoRepository;
use App\Repository\AnimalRepository;
use App\Service\PhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use Intervention\Image\Exceptions\DecoderException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Adds and removes the photos of an animal of the logged-in shelter.
 * The photos are read with the animal (GET /api/me/animals/{id}).
 */
#[IsGranted('ROLE_SHELTER')]
#[Route('/api/me/animals/{id}/photos', requirements: ['id' => '\d+'])]
final class AnimalPhotoController extends AbstractController
{
    private const FILE_MESSAGE = 'Choisissez une photo de 10 Mo maximum.';

    public function __construct(
        private readonly AdvertiserRepository $advertiserRepository,
        private readonly AnimalRepository $animalRepository,
        private readonly AnimalPhotoRepository $photoRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly PhotoStorage $photoStorage,
        private readonly ValidatorInterface $validator,
        #[Autowire(param: 'app.max_animal_photos')]
        private readonly int $maxPhotos,
    ) {
    }

    #[Route('', methods: ['POST'])]
    public function upload(int $id, Request $request): JsonResponse
    {
        $animal = $this->findMyAnimal($id);
        if (count($animal->getPhotos()) >= $this->maxPhotos) {
            return $this->error("Le maximum est de {$this->maxPhotos} photos par animal.");
        }

        // No file, or a request above post_max_size (PHP then drops everything)
        $file = $request->files->get('photo');
        if (!$file instanceof UploadedFile) {
            return $this->error(self::FILE_MESSAGE);
        }

        $violations = $this->validator->validate($file, [
            new Assert\Image(
                maxSize: '10M',
                mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                // A larger photo would not fit in memory once opened
                maxPixels: 25_000_000,
                mimeTypesMessage: 'Choisissez une photo JPEG, PNG ou WebP.',
                maxSizeMessage: self::FILE_MESSAGE,
                uploadIniSizeErrorMessage: self::FILE_MESSAGE,
                sizeNotDetectedMessage: 'Cette photo est illisible.',
                maxPixelsMessage: 'Cette photo est trop grande : 25 millions de pixels maximum.',
            ),
        ]);
        if (count($violations) > 0) {
            return $this->error((string) $violations->get(0)->getMessage());
        }

        try {
            $name = $this->photoStorage->save($file->getPathname());
        } catch (DecoderException) {
            return $this->error('Cette photo est illisible.');
        }

        $this->entityManager->persist(new AnimalPhoto($animal, $name));
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_CREATED);
    }

    #[Route('/{photoId}', requirements: ['photoId' => '\d+'], methods: ['DELETE'])]
    public function delete(int $id, int $photoId): JsonResponse
    {
        $photo = $this->photoRepository->findOneBy(['id' => $photoId, 'animal' => $this->findMyAnimal($id)]);
        if (null === $photo) {
            throw $this->createNotFoundException();
        }

        $this->entityManager->remove($photo);
        $this->entityManager->flush();
        $this->photoStorage->delete($photo->getName());

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function findMyAnimal(int $id): Animal
    {
        $advertiser = $this->advertiserRepository->findOneBy(['user' => $this->getUser()]);
        if (AdvertiserStatus::Validated !== $advertiser?->getStatus()) {
            throw $this->createAccessDeniedException('Only a validated shelter can manage photos.');
        }

        // Someone else's animal -> 404
        return $this->animalRepository->findOneBy(['id' => $id, 'advertiser' => $advertiser])
            ?? throw $this->createNotFoundException();
    }

    private function error(string $message): JsonResponse
    {
        return $this->json(['message' => $message], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
