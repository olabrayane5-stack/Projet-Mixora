<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Enregistre une image envoyée par l'admin en WebP compressé (qualité 82, largeur max 1600 px).
 * Si la conversion échoue (fichier illisible, GD sans WebP), le fichier original est conservé.
 */
final class ImageUpload
{
    public const QUALITY = 82;

    public const MAX_WIDTH = 1600;

    public static function store(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if ($extension === 'webp' || ! function_exists('imagewebp')) {
            return $file->store($directory, $disk);
        }

        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            return $file->store($directory, $disk);
        }

        $width = imagesx($image);

        if ($width > self::MAX_WIDTH) {
            $resized = imagescale($image, self::MAX_WIDTH, (int) round(imagesy($image) * self::MAX_WIDTH / $width));

            if ($resized !== false) {
                imagedestroy($image);
                $image = $resized;
            }
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        ob_start();
        $converted = imagewebp($image, null, self::QUALITY);
        $webp = (string) ob_get_clean();
        imagedestroy($image);

        if (! $converted || $webp === '') {
            return $file->store($directory, $disk);
        }

        $path = trim($directory, '/').'/'.Str::uuid().'.webp';
        Storage::disk($disk)->put($path, $webp);

        return $path;
    }
}
