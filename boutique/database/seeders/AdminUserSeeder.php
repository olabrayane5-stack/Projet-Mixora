<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Comptes d'administration de départ (à changer avant la mise en ligne).
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'irene@mixora.bj'],
            [
                'name' => 'Irène TOMEGAH',
                'phone' => '+22990000001',
                'password' => 'Mixora2026!',
                'role' => UserRole::Proprietaire,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'gestion@mixora.bj'],
            [
                'name' => 'Gestionnaire MIXORA',
                'phone' => '+22990000002',
                'password' => 'Mixora2026!',
                'role' => UserRole::Gestionnaire,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
