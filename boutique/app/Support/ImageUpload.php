<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Enregistre une image envoyée par l'admin en WebP compressé (qualité 85, largeur max 1600 px)
 * et génère des vignettes WebP (480 px pour les cartes et paniers, 1000 px pour les fiches produit).
 * Si la conversion échoue (fichier illisible, GD sans WebP), le fichier original est conservé.
 */
final class ImageUpload
{
    public const QUALITY = 85;

    public const MAX_WIDTH = 1600;

    public const THUMB_WIDTH = 480;

    public const MEDIUM_WIDTH = 1000;

    /**
     * Largeurs des vignettes générées (fichiers « nom-480.webp », « nom-1000.webp »).
     *
     * @var list<int>
     */
    public const VARIANT_WIDTHS = [self::THUMB_WIDTH, self::MEDIUM_WIDTH];

    public static function store(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return $file->store($directory, $disk);
        }

        $contents = (string) file_get_contents($file->getRealPath());
        $image = self::decode($contents);

        if ($image === null) {
            return $file->store($directory, $disk);
        }

        // WebP déjà optimisé : on garde le fichier d'origine, seules les vignettes sont créées.
        if ($extension === 'webp') {
            $path = $file->store($directory, $disk);
            self::writeVariants($image, $path, $disk);
            imagedestroy($image);

            return $path;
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

        $webp = self::encode($image);

        if ($webp === null) {
            imagedestroy($image);

            return $file->store($directory, $disk);
        }

        $path = trim($directory, '/').'/'.Str::uuid().'.webp';
        Storage::disk($disk)->put($path, $webp);
        self::writeVariants($image, $path, $disk);
        imagedestroy($image);

        return $path;
    }

    /**
     * Chemin de la vignette d'une image (« products/abc.webp » → « products/abc-480.webp »).
     */
    public static function variantPath(string $path, int $width = self::THUMB_WIDTH): string
    {
        $normalized = str_replace('\\', '/', $path);
        $directory = dirname($normalized);
        $directory = $directory === '.' ? '' : trim($directory, '/');
        $filename = pathinfo($normalized, PATHINFO_FILENAME);

        return ($directory !== '' ? $directory.'/' : '').$filename.'-'.$width.'.webp';
    }

    /**
     * URL de la vignette si elle existe, sinon URL de l'image d'origine (fichiers importés avant les vignettes).
     */
    public static function variantUrl(string $path, int $width = self::THUMB_WIDTH, string $disk = 'public'): string
    {
        $diskInstance = Storage::disk($disk);
        $variant = self::variantPath($path, $width);

        return $diskInstance->url($diskInstance->exists($variant) ? $variant : $path);
    }

    /**
     * Génère les vignettes manquantes d'une image déjà stockée (commande images:variants, duplication).
     */
    public static function generateVariants(string $path, string $disk = 'public'): bool
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return false;
        }

        $diskInstance = Storage::disk($disk);

        if (! $diskInstance->exists($path)) {
            return false;
        }

        try {
            $fullPath = $diskInstance->path($path);
        } catch (Throwable) {
            return false;
        }

        if (! is_file($fullPath)) {
            return false;
        }

        $contents = @file_get_contents($fullPath);
        $image = $contents !== false ? self::decode($contents) : null;

        if ($image === null) {
            return false;
        }

        self::writeVariants($image, $path, $disk);
        imagedestroy($image);

        return true;
    }

    /**
     * Copie une image du stockage public avec ses vignettes (duplication d'un produit).
     */
    public static function copy(string $from, string $to, string $disk = 'public'): bool
    {
        $copied = Storage::disk($disk)->copy($from, $to);

        if ($copied) {
            self::generateVariants($to, $disk);
        }

        return $copied;
    }

    /**
     * Supprime l'image et ses vignettes.
     */
    public static function delete(string $path, string $disk = 'public'): void
    {
        Storage::disk($disk)->delete(array_merge(
            [$path],
            array_map(fn (int $width): string => self::variantPath($path, $width), self::VARIANT_WIDTHS)
        ));
    }

    private static function writeVariants(GdImage $source, string $path, string $disk): void
    {
        $sourceWidth = imagesx($source);

        if ($sourceWidth <= self::THUMB_WIDTH) {
            return;
        }

        $sourceHeight = imagesy($source);
        $diskInstance = Storage::disk($disk);

        foreach (self::VARIANT_WIDTHS as $maxWidth) {
            if ($sourceWidth <= $maxWidth) {
                continue;
            }

            $variant = self::variantPath($path, $maxWidth);

            // Une vignette déjà présente (image dupliquée ou retraitement) n'est pas réécrite.
            if ($diskInstance->exists($variant)) {
                continue;
            }

            $copy = imagescale($source, $maxWidth, max(1, (int) round($sourceHeight * $maxWidth / $sourceWidth)));

            if ($copy === false) {
                continue;
            }

            if (! imageistruecolor($copy)) {
                imagepalettetotruecolor($copy);
            }

            $data = self::encode($copy);
            imagedestroy($copy);

            if ($data !== null) {
                $diskInstance->put($variant, $data);
            }
        }
    }

    private static function decode(string $contents): ?GdImage
    {
        $image = @imagecreatefromstring($contents);

        return $image === false ? null : $image;
    }

    private static function encode(GdImage $image): ?string
    {
        ob_start();
        $converted = imagewebp($image, null, self::QUALITY);
        $data = (string) ob_get_clean();

        return $converted && $data !== '' ? $data : null;
    }
}
