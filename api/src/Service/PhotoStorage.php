<?php

declare(strict_types=1);

namespace App\Service;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use League\Flysystem\FilesystemOperator;

/**
 * Turns a photo into two WebP files and stores them. The original is not kept,
 * so the GPS position hidden in a phone photo is never published.
 */
final class PhotoStorage
{
    public function __construct(private readonly FilesystemOperator $photosStorage)
    {
    }

    /**
     * Saves both sizes and returns their common random name.
     */
    public function save(string $filePath): string
    {
        $name = bin2hex(random_bytes(16));
        // decodeAnimation: only the first frame of an animated picture is kept.
        // autoOrientation: turning a full-size photo takes too much memory,
        // orient() does it once the photo is reduced
        $image = ImageManager::usingDriver(Driver::class, decodeAnimation: false, autoOrientation: false)
            ->decodePath($filePath);

        // From the largest to the smallest; never enlarges a small photo
        foreach (['card' => 1080, 'thumb' => 300] as $size => $pixels) {
            $image->scaleDown($pixels, $pixels);
            // Turns a photo taken upright (does nothing the second time)
            $image->orient();
            $webp = $image->encode(new WebpEncoder(quality: 80));
            $this->photosStorage->write("$name-$size.webp", (string) $webp);
        }

        return $name;
    }

    public function delete(string $name): void
    {
        $this->photosStorage->delete("$name-card.webp");
        $this->photosStorage->delete("$name-thumb.webp");
    }
}
