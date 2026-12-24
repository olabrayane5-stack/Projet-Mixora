<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Ancien mot de passe de démonstration : interdit en production.
     */
    private const DEFAULT_PASSWORD = 'Mixora2026!';

    /**
     * Comptes d'administration de départ.
     * Le mot de passe est lu dans ADMIN_DEMO_PASSWORD (.env), jamais écrit ici.
     */
    public function run(): void
    {
        $password = config('mixora.admin_demo_password');

        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException(
                'ADMIN_DEMO_PASSWORD est vide : renseignez-le dans le fichier .env avant de lancer les seeders.'
            );
        }

        if (app()->environment('production') && $password === self::DEFAULT_PASSWORD) {
            throw new RuntimeException(
                'ADMIN_DEMO_PASSWORD utilise le mot de passe de démonstration : choisissez un mot de passe fort dans .env avant la mise en ligne.'
            );
        }

        User::updateOrCreate(
            ['email' => 'irene@mixora.bj'],
            [
                'name' => 'Irène TOMEGAH',
                'phone' => '+22990000001',
                'password' => $password,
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
                'password' => $password,
                'role' => UserRole::Gestionnaire,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
