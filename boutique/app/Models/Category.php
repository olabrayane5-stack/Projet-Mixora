<?php

namespace App\Models;

use App\Support\ImageUpload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'image',
        'sort_order',
        'is_visible',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Produit utilisé en repli pour illustrer le rayon quand celui-ci n'a pas
     * d'image propre : le premier produit disponible (en ligne et en stock)
     * disposant d'au moins une photo.
     *
     * @return HasOne<Product, $this>
     */
    public function coverProduct(): HasOne
    {
        return $this->hasOne(Product::class)
            ->available()
            ->whereHas('images')
            ->oldest('id');
    }

    /**
     * URL de l'image affichée pour le rayon : image du rayon ajoutée dans
     * l'administration en priorité, sinon photo du produit de repli.
     */
    public function coverImageUrl(): ?string
    {
        if ($this->image) {
            return Storage::disk('public')->url($this->image);
        }

        return $this->coverProduct?->images->first()?->url();
    }

    /**
     * Vignette de l'image propre du rayon (upload admin), repli sur l'image d'origine.
     */
    public function imageThumbUrl(int $width = ImageUpload::THUMB_WIDTH): ?string
    {
        return $this->image ? ImageUpload::variantUrl($this->image, $width) : null;
    }

    /**
     * Même logique que coverImageUrl(), en privilégiant la vignette légère.
     */
    public function coverThumbUrl(int $width = ImageUpload::THUMB_WIDTH): ?string
    {
        if ($this->image) {
            return ImageUpload::variantUrl($this->image, $width);
        }

        return $this->coverProduct?->images->first()?->thumbUrl($width);
    }

    /**
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /**
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Monogramme affiché à la place de l'image du rayon (maquettes : B, M, C, É, K, Mo).
     */
    public function getMonogramAttribute(): string
    {
        $name = trim((string) $this->name);

        if (mb_stripos($name, 'mode') === 0) {
            return 'Mo';
        }

        return mb_strtoupper(mb_substr($name, 0, 1));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
