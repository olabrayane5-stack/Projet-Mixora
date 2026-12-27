# Projet MIXORA - dossier unique du projet

Ce dossier contient TOUT le projet MIXORA (boutique e-commerce Porto-Novo, Benin).
Il peut etre deplace, renomme ou copie tel quel : tout est dedans.

## Structure

- `boutique/` : l'application Laravel (site cliente mobile-first + administration). A installer au debut de J1.
- `docs/` : cahier des charges complet (`CAHIER_DES_CHARGES.md`), journal de session (`JOURNAL_SESSION.md`), recette interne (`RECETTE_INTERNE.md`), guide d'utilisation de l'administration (`GUIDE_ADMIN.md`) et guide de mise en ligne (`DEPLOIEMENT.md`).
- `maquettes/` : wireframes, maquettes finales haute fidelite, wireframes Balsamiq (`.bmml`), parcours de commande, plan de developpement et scripts de generation des PDF.
- `reference/mixora-php/` : code PHP natif de l'ami, conserve uniquement comme reference (ne pas modifier, ne fait pas partie de la livraison).

## Premiere etape (une seule fois)

1. Double-cliquer sur `_initialiser.bat` : il copie `docs/`, `maquettes/` et `reference/mixora-php/` depuis l'ancien dossier `C:\xampp\htdocs\mixora` vers ce dossier.
2. Ouvrir opencode dans ce dossier `Projet_Mixora` (nouveau dossier de travail).
3. L'ancien dossier `C:\xampp\htdocs\mixora` peut ensuite etre conserve comme sauvegarde ou supprime apres verification.

Si l'ancien dossier n'est plus a `C:\xampp\htdocs\mixora`, ouvrir `_initialiser.bat` avec le Bloc-notes et adapter la ligne `set "SRC=..."`.

## Mise en route locale

- Application : `boutique/` (Laravel 12 + Tailwind CSS v4 + Alpine.js). Voir `boutique/README.md` pour l'installation detaillee.
- URL locale XAMPP : `http://localhost/Projet_Mixora/boutique/public` (ou vhost pointant sur `boutique/public`).
- Administration : `http://localhost/Projet_Mixora/boutique/public/bureau-mixora-7k9x` (chemin discret, `ADMIN_PATH` dans `boutique/.env`).
- Base de donnees : MySQL via XAMPP, base `mixora`, configuration dans `boutique/.env`.
- Comptes de demonstration (a changer avant mise en ligne) :
  - proprietaire : `irene@mixora.bj`
  - gestionnaire : `gestion@mixora.bj`
  - mot de passe : defini par `ADMIN_DEMO_PASSWORD` dans `boutique/.env` (obligatoire pour lancer les seeders ; refuse s'il est vide ou egal a l'ancien mot de passe de demonstration en production).
- Commandes utiles (depuis `boutique/`) :
  - `C:\xampp\php\php.exe artisan migrate:fresh --seed --force`
  - `C:\xampp\php\php.exe artisan test`
  - `npm run build`
- Etat d'avancement : J1-J16 termines cote developpement : site fonctionnellement complet (jalon J14), durci (journaux, sauvegardes, tests) et recette interne documentee (`docs/RECETTE_INTERNE.md`). Les 14 produits de demonstration disposent de visuels illustres de demonstration (WebP, a remplacer par les vraies photos). Restent les contenus reels et la recette cliente (J17-J20), qui necessitent la cliente et l'hebergement.

## Regles du projet

- Suivre le plan de 20 jours dans `maquettes/finales/PLAN_DEVELOPPEMENT_V1.txt`.
- Mettre a jour `docs/JOURNAL_SESSION.md` a chaque etape importante.
- Commandes terminal (PHP, Composer, artisan, tests) a executer avec le PHP de XAMPP : `C:\xampp\php\php.exe`.
