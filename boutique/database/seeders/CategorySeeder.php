<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Les 6 rayons MIXORA (questionnaire cliente, Q6).
        $categories = [
            'Beauté',
            'Maison',
            'Cuisine',
            'Électro',
            'Kids',
            'Mode',
        ];

        foreach ($categories as $index => $name) {
            Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'sort_order' => $index + 1,
                    'is_visible' => true,
                ]
            );
        }
    }
}
