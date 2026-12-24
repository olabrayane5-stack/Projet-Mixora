# MIXORA — Boutique en ligne (Laravel 12)

Application Laravel de la boutique **MIXORA** (Porto-Novo, Bénin) : site cliente mobile-first + administration maison.
Pile technique : PHP 8.2+, Laravel 12, MySQL/MariaDB, Blade, Tailwind CSS v4, Alpine.js, Vite.

## Prérequis

- PHP 8.2+ avec les extensions `pdo_mysql`, `mbstring`, `openssl`, `gd`, `intl`, `zip` (PHP de XAMPP : `C:\xampp\php\php.exe`)
- MySQL / MariaDB (XAMPP)
- Node.js 20+ et npm
- Composer (`C:\xampp\php\composer.phar` en local)

## Installation

```bat
cd C:\xampp\htdocs\Projet_Mixora\boutique

:: 1. Dépendances PHP
C:\xampp\php\php.exe C:\xampp\php\composer.phar install

:: 2. Fichier d'environnement (renseigner DB_*, MAIL_*, APP_URL et ADMIN_DEMO_PASSWORD)
copy .env.example .env
C:\xampp\php\php.exe artisan key:generate
:: Définir ADMIN_DEMO_PASSWORD dans .env (mot de passe des comptes admin de démonstration)

:: 3. Base de données (créer la base `mixora` dans MySQL)
C:\xampp\php\php.exe artisan migrate:fresh --seed

:: 4. Lien public pour les images (storage/app/public → public/storage)
C:\xampp\php\php.exe artisan storage:link

:: 5. Assets front (Tailwind + Alpine)
npm install
npm run build        :: ou `npm run dev` en développement
```

## Accès

| Espace | URL |
| --- | --- |
| Site cliente | `http://localhost/Projet_Mixora/boutique/public` |
| Administration | `http://localhost/Projet_Mixora/boutique/public/admin` |

Comptes créés par le seeder (mot de passe lu dans `ADMIN_DEMO_PASSWORD` du fichier `.env` local ; à changer avant toute mise en ligne) :

| Rôle | Email | Mot de passe |
| --- | --- | --- |
| Propriétaire | `irene@mixora.bj` | défini par `ADMIN_DEMO_PASSWORD` dans `.env` |
| Gestionnaire boutique | `gestion@mixora.bj` | défini par `ADMIN_DEMO_PASSWORD` dans `.env` |

> En production, `AdminUserSeeder` refuse un `ADMIN_DEMO_PASSWORD` vide ou égal à l'ancien mot de passe de démonstration (voir `docs/DEPLOIEMENT.md`).

> Mot de passe oublié : un lien de réinitialisation est envoyé par email (en local `MAIL_MAILER=log` : lien écrit dans `storage/logs/laravel.log`).

## Rôles et permissions

| Action | Propriétaire | Gestionnaire | Lecteur |
| --- | :-: | :-: | :-: |
| Voir le tableau de bord | oui | oui | oui |
| Gérer les rayons | oui | oui | non |
| Gérer les produits, commandes, zones, clientes (à venir) | oui | oui | non |
| Réglages du magasin, comptes admin | oui | non | non |

Implémentation : colonne `users.role` (enum `App\Enums\UserRole`), middleware `admin` et `permission:xxx`
(`bootstrap/app.php`), méthode `User::hasPermission()`.

## Structure utile

- `app/Enums/` : rôles, statuts de commande, paiements, modes de livraison, mouvements de stock.
- `app/Models/` : `User`, `Address`, `Category`, `Product`, `ProductImage`, `Zone`, `Setting` (cache), `Order`, `OrderItem`, `OrderStatusHistory`, `StockMove`, `Page`.
- `app/Support/` : `Format` (FCFA, WhatsApp), `Store` (infos magasin depuis les réglages), `Cart` (panier en session).
- `app/Http/Middleware/` : `EnsureUserIsAdmin`, `EnsureUserHasPermission`.
- `resources/views/layouts/` : `client.blade.php` (header, drawer, bottom nav, footer, WhatsApp, cookies) et `admin.blade.php` (sidebar, topbar, toasts).
- `resources/views/components/` : `product-card`, `icon`, `checkout/stepper`, `ui/button`, `ui/input`, `ui/textarea`, `ui/badge`, `ui/card`, `ui/alert`, `ui/empty-state`, `ui/modal`, `ui/toast`, `ui/pagination`, `admin/sidebar`.
- `resources/views/client/` : `home`, `shop/index` (boutique + rayon), `shop/categories` (nos rayons), `products/show` (fiche produit), `cart/index` (panier), `checkout/info` + `checkout/payment` + `checkout/confirmation` (tunnel de commande), `orders/track` (suivi), `auth/` (connexion, inscription, mot de passe oublié/réinitialisation), `account/` (accueil, commandes, détail, adresses, informations), `contact`, `pages/show`.
- `resources/views/errors/404.blade.php` : page introuvable personnalisée.
- `resources/views/admin/` : `dashboard`, `categories/index` + `categories/form`, `products/index` + `products/form`, `orders/index` + `orders/show`, `sales/create` (vente au comptoir), `zones/index` + `zones/form`, `customers/index` + `customers/show`, `admins/index` + `admins/form`, `settings/edit`, `auth/login` + `auth/password`.
- `resources/views/mail/` : emails HTML de confirmation cliente et d'alerte nouvelle commande.
- `resources/views/pdf/receipt.blade.php` : reçu de commande A4 en PDF (dompdf).
- `app/Services/CreateOrder.php` : enregistrement transactionnel d'une commande (stock verrouillé, référence du jour, lignes à prix figés, mouvements de stock).
- `resources/css/app.css` : design system Tailwind v4 (`@theme` : couleurs, polices, ombre, rayon).
- `database/seeders/` : réglages, 6 rayons, 3 zones, pages légales, 2 admins, 14 produits de démonstration + leurs visuels illustrés (`database/seeders/visuels/*.webp`, copiés dans `storage/app/public/products/demo-*.webp` ; générateur `generer_visuels_demo.php`, voir `visuels/README.md`).
- `tests/Feature/` : accueil, authentification admin, permissions, rayons, produits admin (photos, validation, duplication, suppression, import/export CSV), commandes admin (filtres, statuts + email, annulation stock, note interne, export, reçu), zones admin, mot de passe admin, clientes admin, administrateurs (invitation, rôles, garde-fous), réglages, boutique/rayon (recherche, tri, filtres, pagination), fiche produit, panier (session, page, quantités, annulation), tunnel de commande (validation, zones, paiements actifs), enregistrement des commandes (stock, prix figés, référence, emails), suivi de commande, reçu PDF (URL signée), boutique fermée, comptes clientes (inscription, connexion email/téléphone, mot de passe oublié, rattachement des commandes invitées) et espace compte (commandes, adresses, informations).

## Commandes courantes

```bat
C:\xampp\php\php.exe artisan migrate:fresh --seed --force   :: réinitialiser la base de démo
C:\xampp\php\php.exe artisan test                           :: tests PHPUnit (SQLite en mémoire)
C:\xampp\php\php.exe artisan route:list                     :: liste des routes
C:\xampp\php\php.exe artisan config:clear
npm run build
```

## Configuration locale (`.env`)

- `APP_URL=http://localhost/Projet_Mixora/boutique/public`
- `APP_TIMEZONE=Africa/Porto-Novo`, `APP_LOCALE=fr`, `APP_FAKER_LOCALE=fr_FR`
- `DB_CONNECTION=mysql`, `DB_DATABASE=mixora`, `DB_USERNAME=root`, `DB_PASSWORD=`
- `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`
- `MAIL_MAILER=log` en local (les emails sont écrits dans `storage/logs/laravel.log`)

> En V1, les paiements (MTN MoMo, Celtis Money, à la livraison, en magasin — PayPal seulement après
> confirmation de la cliente) sont confirmés hors ligne via WhatsApp.

## Avancement

Voir `../docs/JOURNAL_SESSION.md` et le plan `../maquettes/finales/PLAN_DEVELOPPEMENT_V1.txt`.
J1–J16 sont réalisés côté développement (socle, design system, admin complet, catalogue boutique/rayon avec recherche/tri/filtres,
fiche produit avec galerie, produits similaires, WhatsApp pré-rempli et ajout au panier en session,
panier complet avec quantités/annulation/livraison estimée, tunnel de commande infos/paiement,
enregistrement transactionnel des commandes avec référence CMD-AAAAMMJJ-XXXX, page de confirmation,
suivi par référence + téléphone, emails cliente/magasin, reçu PDF signé, administration des produits
avec photos et import/export CSV, des commandes avec statuts/annulation/note interne, des zones de
livraison, réglages complets (dont boutique ouverte/fermée effective), changement de mot de passe,
clientes et administrateurs avec garde-fous, comptes clientes avec connexion email/téléphone,
mot de passe oublié, espace Mon compte, adresses et historique des commandes,
page contact, contenus/FAQ et 404 personnalisée, emails complets et statut de paiement manuel,
journal d'activité admin et scripts de sauvegarde, visuels illustrés de démonstration pour les 14 produits, recette interne documentée) ;
les contenus réels et la recette cliente restent à faire avec la cliente (voir ../docs/RECETTE_INTERNE.md).
