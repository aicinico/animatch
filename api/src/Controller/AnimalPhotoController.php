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
use App\Service\PhotoUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Adds and removes the photos of an animal of the logged-in shelter.
 * The photos are read with the animal (GET /api/me/animals/{id}).
 */
#[IsGranted('ROLE_SHELTER')]
#[Route('/api/me/animals/{id}/photos', requirements: ['id' => '\d+'])]
final class AnimalPhotoController extends AbstractController
{
    public function __construct(
        private readonly AdvertiserRepository $advertiserRepository,
        private readonly AnimalRepository $animalRepository,
        private readonly AnimalPhotoRepository $photoRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly PhotoStorage $photoStorage,
        private readonly PhotoUploader $photoUploader,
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

        try {
            $name = $this->photoUploader->upload($request);
        } catch (UnprocessableEntityHttpException $exception) {
            return $this->error($exception->getMessage());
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
