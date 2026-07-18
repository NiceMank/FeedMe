<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Réduit les images trop larges (1600 px par défaut) après upload.
 * Nécessite ext-gd (ou changer le Driver pour Imagick).
 */
class ProcessPostImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public string $disk,
        public string $path,
        public int $maxWidth = 1600,
    ) {}

    public function handle(): void
    {
        $storage = Storage::disk($this->disk);

        if (! $storage->exists($this->path)) {
            return;
        }

        $manager = new ImageManager(new Driver());
        $image = $manager->read($storage->get($this->path));

        if ($image->width() <= $this->maxWidth) {
            return;
        }

        $image->scale(width: $this->maxWidth);

        $storage->put($this->path, (string) $image->encode());
    }
}
