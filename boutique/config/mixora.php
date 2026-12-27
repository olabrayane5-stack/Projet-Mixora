<?php

return [
    /*
     * Mot de passe des comptes administrateurs de démonstration créés par
     * AdminUserSeeder (à définir dans .env, compatible config:cache).
     * En production, un mot de passe vide ou égal au mot de passe de
     * démonstration est refusé par le seeder.
     */
    'admin_demo_password' => env('ADMIN_DEMO_PASSWORD'),

    /*
     * Chemin discret de l'administration (sans slash), pour qu'elle ne soit
     * pas devinable par simple ajout de « /admin » à l'adresse du site.
     * Modifiable sans toucher au code via ADMIN_PATH dans .env (un mot ou
     * suite de mots reliés par des tirets). Les noms de routes restent
     * « admin.* » : tous les liens générés suivent automatiquement.
     */
    'admin_path' => env('ADMIN_PATH', 'bureau-mixora-7k9x'),
];
