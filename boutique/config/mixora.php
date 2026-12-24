<?php

return [
    /*
     * Mot de passe des comptes administrateurs de démonstration créés par
     * AdminUserSeeder (à définir dans .env, compatible config:cache).
     * En production, un mot de passe vide ou égal au mot de passe de
     * démonstration est refusé par le seeder.
     */
    'admin_demo_password' => env('ADMIN_DEMO_PASSWORD'),
];
