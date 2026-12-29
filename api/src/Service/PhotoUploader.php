<?php

declare(strict_types=1);

namespace App\Service;

use Intervention\Image\Exceptions\DecoderException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Checks the photo sent in a request, then stores it.
 * Same rules for the animals and the adopters.
 */
final class PhotoUploader
{
    private const FILE_MESSAGE = 'Choisissez une photo de 10 Mo maximum.';

    public function __construct(
        private readonly PhotoStorage $photoStorage,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * Returns the name of the stored photo (see PhotoStorage).
     *
     * @throws UnprocessableEntityHttpException with a message for the user
     */
    public function upload(Request $request): string
    {
        // No file, or a request above post_max_size (PHP then drops everything)
        $file = $request->files->get('photo');
        if (!$file instanceof UploadedFile) {
            throw new UnprocessableEntityHttpException(self::FILE_MESSAGE);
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
            throw new UnprocessableEntityHttpException((string) $violations->get(0)->getMessage());
        }

        try {
            return $this->photoStorage->save($file->getPathname());
        } catch (DecoderException) {
            throw new UnprocessableEntityHttpException('Cette photo est illisible.');
        }
    }
}
