<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AdopterProfile;
use App\Repository\AdopterProfileRepository;
use App\Service\PhotoStorage;
use App\Service\PhotoUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Sets and removes the photo of the logged-in adopter.
 * The photo is read with the profile (GET /api/me/profile).
 */
#[IsGranted('ROLE_ADOPTER')]
#[Route('/api/me/profile/photo')]
final class ProfilePhotoController extends AbstractController
{
    public function __construct(
        private readonly AdopterProfileRepository $profileRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly PhotoStorage $photoStorage,
        private readonly PhotoUploader $photoUploader,
    ) {
    }

    // Replaces the current photo, if there is one
    #[Route('', methods: ['POST'])]
    public function upload(Request $request): JsonResponse
    {
        $profile = $this->findMyProfile();

        try {
            $name = $this->photoUploader->upload($request);
        } catch (UnprocessableEntityHttpException $exception) {
            return $this->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->changePhoto($profile, $name);

        return $this->json($profile->getPhoto(), Response::HTTP_CREATED);
    }

    #[Route('', methods: ['DELETE'])]
    public function delete(): JsonResponse
    {
        $this->changePhoto($this->findMyProfile(), null);

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    // The old files are deleted last: the profile never points to a missing photo
    private function changePhoto(AdopterProfile $profile, ?string $name): void
    {
        $oldName = $profile->getPhotoName();
        $profile->setPhotoName($name);
        $this->entityManager->flush();

        if (null !== $oldName) {
            $this->photoStorage->delete($oldName);
        }
    }

    private function findMyProfile(): AdopterProfile
    {
        return $this->profileRepository->findOneBy(['user' => $this->getUser()])
            ?? throw $this->createNotFoundException('Fill in the profile first.');
    }
}
