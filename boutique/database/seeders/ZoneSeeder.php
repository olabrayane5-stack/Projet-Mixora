<?php

namespace Database\Seeders;

use App\Models\Zone;
use Illuminate\Database\Seeder;

class ZoneSeeder extends Seeder
{
    public function run(): void
    {
        // Hypothèses par défaut du cahier des charges (§3.3) : modifiables dans l'administration.
        $zones = [
            ['name' => 'Porto-Novo', 'fee' => 1000],
            ['name' => 'Cotonou', 'fee' => 1500],
            ['name' => 'Autres villes du Bénin', 'fee' => 3000],
        ];

        foreach ($zones as $zone) {
            Zone::updateOrCreate(
                ['name' => $zone['name']],
                ['fee' => $zone['fee'], 'is_active' => true]
            );
        }
    }
}
