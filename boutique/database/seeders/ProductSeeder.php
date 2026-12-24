<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Catalogue de démonstration (J1-J2) : prix, stocks et visuels fictifs,
     * à remplacer par les vrais produits et photos de la cliente (J16-J17).
     *
     * Les visuels d'illustration (database/seeders/visuels/*.webp) sont copiés
     * dans storage/app/public/products et rattachés au produit s'il n'a pas déjà
     * de photos (ou s'il a déjà ce visuel « demo- », pour rester idempotent).
     * Un produit qui a reçu ses vraies photos n'est donc jamais complété par un visuel de démo.
     */
    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'slug');

        $products = [
            ['category' => 'beaute', 'name' => 'Crème éclat visage', 'price' => 12000, 'old_price' => 15000, 'stock' => 14, 'unit' => 'pot', 'is_new' => true, 'description' => "Crème hydratante pour un teint lumineux au quotidien.\nFormule douce, convient aux peaux normales à sèches."],
            ['category' => 'beaute', 'name' => 'Savon karité', 'price' => 3500, 'old_price' => null, 'stock' => 40, 'unit' => 'pièce', 'is_new' => false, 'description' => "Savon artisanal enrichi au beurre de karité.\nPour une peau douce et nourrie."],
            ['category' => 'beaute', 'name' => 'Huile de coco', 'price' => 6000, 'old_price' => null, 'stock' => 22, 'unit' => 'flacon', 'is_new' => false, 'description' => "Huile de coco vierge, multi-usages : peau, cheveux et soins."],
            ['category' => 'beaute', 'name' => 'Baume à lèvres', 'price' => 2500, 'old_price' => null, 'stock' => 0, 'unit' => 'pièce', 'is_new' => false, 'description' => "Baume nourrissant à la cire d'abeille.\nProduit momentanément épuisé."],
            ['category' => 'maison', 'name' => 'Bougie vanille', 'price' => 4500, 'old_price' => null, 'stock' => 18, 'unit' => 'pièce', 'is_new' => true, 'description' => "Bougie parfumée à la vanille pour une maison chaleureuse."],
            ['category' => 'maison', 'name' => 'Coussin décoratif', 'price' => 8500, 'old_price' => 10000, 'stock' => 9, 'unit' => 'pièce', 'is_new' => false, 'description' => "Coussin tissu wax, finitions soignées, pour égayer votre salon."],
            ['category' => 'cuisine', 'name' => 'Ensemble de bols', 'price' => 15000, 'old_price' => null, 'stock' => 7, 'unit' => 'lot de 6', 'is_new' => false, 'description' => "Six bols résistants pour le service quotidien."],
            ['category' => 'cuisine', 'name' => 'Théière en verre', 'price' => 9500, 'old_price' => null, 'stock' => 5, 'unit' => 'pièce', 'is_new' => true, 'description' => "Théière en verre borosilicate avec filtre intégré."],
            ['category' => 'electro', 'name' => 'Ventilateur rechargeable', 'price' => 22000, 'old_price' => 26000, 'stock' => 4, 'unit' => 'pièce', 'is_new' => true, 'description' => "Ventilateur rechargeable avec batterie intégrée.\nIdéal en cas de coupure de courant."],
            ['category' => 'electro', 'name' => 'Bouilloire électrique', 'price' => 18000, 'old_price' => null, 'stock' => 11, 'unit' => 'pièce', 'is_new' => false, 'description' => "Bouilloire électrique 1,8 L à arrêt automatique."],
            ['category' => 'kids', 'name' => 'Sac à dos enfant', 'price' => 7500, 'old_price' => null, 'stock' => 16, 'unit' => 'pièce', 'is_new' => true, 'description' => "Sac à dos coloré et léger pour l'école."],
            ['category' => 'kids', 'name' => 'Jeu de construction', 'price' => 11000, 'old_price' => 13000, 'stock' => 8, 'unit' => 'boîte', 'is_new' => false, 'description' => "Jeu de construction créatif pour les enfants dès 4 ans."],
            ['category' => 'mode', 'name' => 'Robe pagne élégante', 'price' => 25000, 'old_price' => null, 'stock' => 3, 'unit' => 'pièce', 'is_new' => true, 'description' => "Robe en pagne wax, coupe ajustée, confectionnée localement."],
            ['category' => 'mode', 'name' => 'Sac à main cuir', 'price' => 32000, 'old_price' => 38000, 'stock' => 6, 'unit' => 'pièce', 'is_new' => false, 'description' => "Sac à main en cuir, plusieurs compartiments, finitions dorées."],
        ];

        foreach ($products as $data) {
            $slug = Str::slug($data['name']);

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $categories[$data['category']],
                    'name' => $data['name'],
                    'price' => $data['price'],
                    'old_price' => $data['old_price'],
                    'stock' => $data['stock'],
                    'unit' => $data['unit'],
                    'description' => $data['description'],
                    'is_visible' => true,
                    'is_new' => $data['is_new'],
                ]
            );

            $this->attachDemoVisual($product, $slug);
        }
    }

    /**
     * Copie le visuel de démonstration dans le stockage public et le rattache au produit.
     */
    private function attachDemoVisual(Product $product, string $slug): void
    {
        $source = database_path('seeders/visuels/'.$slug.'.webp');

        if (! is_file($source)) {
            return;
        }

        $path = 'products/demo-'.$slug.'.webp';
        $hasDemo = $product->images()->where('path', $path)->exists();

        // Le produit a déjà ses propres photos : ne pas ajouter le visuel de démonstration.
        if ($product->images()->exists() && ! $hasDemo) {
            return;
        }

        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, (string) file_get_contents($source));
        }

        if (! $hasDemo) {
            $product->images()->create([
                'path' => $path,
                'sort_order' => 1,
            ]);
        }
    }
}
