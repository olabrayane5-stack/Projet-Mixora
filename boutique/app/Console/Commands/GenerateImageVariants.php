<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\ProductImage;
use App\Support\ImageUpload;
use Illuminate\Console\Command;

class GenerateImageVariants extends Command
{
    protected $signature = 'images:variants';

    protected $description = 'Génère les vignettes WebP (480 et 1000 px) manquantes pour les photos produits et rayons';

    public function handle(): int
    {
        $paths = ProductImage::query()->pluck('path')
            ->merge(Category::query()->whereNotNull('image')->pluck('image'))
            ->filter()
            ->unique()
            ->values();

        $generated = 0;

        foreach ($paths as $path) {
            if (ImageUpload::generateVariants((string) $path)) {
                $generated++;
            }
        }

        $this->info("{$generated} image(s) vérifiée(s) sur {$paths->count()} : les vignettes manquantes sont générées.");

        return self::SUCCESS;
    }
}
