<?php

namespace App\Models;

use App\Support\ImageUpload;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProductImage extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'path',
        'sort_order',
    ];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    /**
     * URL de la vignette WebP (480 px par défaut, ou 1000 px pour la grande photo d'une fiche).
     * Repli sur l'image d'origine quand aucune vignette n'a encore été générée.
     */
    public function thumbUrl(int $width = ImageUpload::THUMB_WIDTH): string
    {
        return ImageUpload::variantUrl($this->path, $width);
    }

    /**
     * Attribut srcset « vignette 480w, vignette 1000w, original 1200w » pour que le navigateur
     * télécharge la plus petite image suffisante. Null sans vignette (comportement d'avant).
     */
    public function srcset(): ?string
    {
        $disk = Storage::disk('public');
        $candidates = [];

        foreach (ImageUpload::VARIANT_WIDTHS as $width) {
            $variant = ImageUpload::variantPath($this->path, $width);

            if ($disk->exists($variant)) {
                $candidates[] = $disk->url($variant).' '.$width.'w';
            }
        }

        if ($candidates === []) {
            return null;
        }

        $originalWidth = $this->originalWidth();

        if ($originalWidth !== null) {
            $candidates[] = $this->url().' '.$originalWidth.'w';
        }

        return implode(', ', $candidates);
    }

    /**
     * Largeur réelle de l'image d'origine en pixels (null si illisible).
     * Sert à ne jamais agrandir la photo de la fiche au-delà de sa taille réelle.
     */
    public function width(): ?int
    {
        $size = $this->originalSize();

        return $size !== null && $size[0] > 0 ? (int) $size[0] : null;
    }

    /**
     * Hauteur réelle de l'image d'origine en pixels (null si illisible).
     */
    public function height(): ?int
    {
        $size = $this->originalSize();

        return $size !== null && $size[1] > 0 ? (int) $size[1] : null;
    }

    private function originalWidth(): ?int
    {
        return $this->width();
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    private function originalSize(): ?array
    {
        try {
            $fullPath = Storage::disk('public')->path($this->path);
        } catch (Throwable) {
            return null;
        }

        if (! is_file($fullPath)) {
            return null;
        }

        $size = @getimagesize($fullPath);

        return is_array($size) ? [(int) $size[0], (int) $size[1]] : null;
    }
}
