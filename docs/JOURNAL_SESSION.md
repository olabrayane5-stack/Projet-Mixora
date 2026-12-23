# MIXORA - Journal de session (à relire pour reprendre le contexte)

Dernière mise à jour : 23/12/2026 (soir) — J1 à J13 réalisés (socle, admin de base, catalogue, fiche produit, panier, tunnel de commande, enregistrement des commandes, suivi, emails, reçu PDF, administration complète, comptes clientes et pages de contenu/contact/404).

## Projet
- Boutique e-commerce MIXORA (Porto-Novo, Bénin) - site cliente mobile-first + administration.
- Stack : Laravel 12 + PHP 8.2+ + MySQL/MariaDB + Blade + Tailwind CSS v4 + Alpine.js + Vite ; admin **maison** (pas de Filament) ; emails SMTP ; PDF dompdf (J14) ; images `storage/app/public`.
- Dossier unique du projet (tout le projet, déplaçable) : `C:\xampp\htdocs\Projet_Mixora\`.
  - `boutique\` = application Laravel 12 (installée et fonctionnelle).
  - `docs\` et `maquettes\` = documentation et maquettes.
  - `reference\mixora-php\` = code PHP natif de l'ami (référence seulement, ne pas modifier).
- Ancien dossier de travail : `C:\xampp\htdocs\mixora\` (source pour `_initialiser.bat`, puis sauvegarde).
- Réponses clientes : `C:\Users\DE-FAVOR\Downloads\mixora_questionnaire.txt`, `mixoraResultats_questionnaires.pdf`.

## Décisions prises
- **Compte obligatoire pour commander ? NON.** Commande invitée par défaut (nom + téléphone WhatsApp, email optionnel). Compte facultatif proposé après la commande / via « Mon compte ». Suivi par référence + téléphone sans compte.
- Couleurs : vert émeraude #0F6B5C (foncé #0a4f44), doré #C9A227 (clair #f3e8c6), blanc, crème #F7F5EF, encre #1e2a26, texte secondaire #6b7b75, filets #e4e0d6 ; titres en Georgia serif, texte en system-ui ; rayon 14 px.
- 6 rayons : Beauté, Maison, Cuisine, Électro, Kids, Mode (la maquette affiche ces libellés courts ; le préfixe « MIXORA » peut être ajouté plus tard).
- Livraison : Porto-Novo 1 000 / Cotonou 1 500 / autres villes 3 000 FCFA ; retrait magasin gratuit ; livraison offerte dès 25 000 FCFA ; horaires 08h–21h.
- Paiements V1 : MTN MoMo, Celtis Money, PayPal (seulement si la cliente confirme), à la livraison, en magasin ; paiement confirmé hors ligne par WhatsApp. En base : `payment_methods` dans les réglages (PayPal désactivé par défaut) ; disponible prochainement dans l'admin (J14).
- Hypothèses : 2 admins de départ (propriétaire + gestionnaire) ; paiement projet 30 % à la commande, 70 % à la livraison.
- **Admin maison** : colonne `users.role` (enum `App\Enums\UserRole`) + middleware `admin` / `permission:xxx` + `User::hasPermission()` (pas de spatie/filament).
- **Dépôt Git** : initialisé à la racine `Projet_Mixora` (convention : `type(scope): description` en français, ex. `feat(admin): gestion des rayons`).

## Environnement de travail (important pour reprendre)
- **Shell opencode** : le lanceur PowerShell par défaut échoue (code 3221225794 / 0xC0000142). Correctif appliqué : `Projet_Mixora\opencode.json` force `cmd.exe` (`{"$schema":"https://opencode.ai/config.json","shell":"C:\\Windows\\System32\\cmd.exe"}`). **Garder ce fichier.** Les pipes `|` et les commandes `php -r` complexes sont instables dans ce shell : écrire de petits scripts `.php` dans `C:\Users\DE-FAVOR\AppData\Local\Temp\opencode\` et les lancer avec `C:\xampp\php\php.exe`.
- Extensions PHP activées dans `C:\xampp\php\php.ini` (sauvegarde `php.ini.bak-mixora`) : `gd`, `intl`, `zip` (openssl, pdo_mysql, mbstring déjà présents).
- Composer 2.11.4 installé dans `C:\xampp\php\composer.phar`.
- MySQL/MariaDB 10.4.32 (XAMPP) : `127.0.0.1:3306`, utilisateur `root`, mot de passe vide. Base créée : `mixora` (utf8mb4_unicode_ci). Ne pas toucher à l'ancienne base `mixora_php`.
- Node v24 / npm 11 (Vite 7, Tailwind v4, Alpine 3).
- PHP : toujours `C:\xampp\php\php.exe` (8.2.12). Artisan : `cd boutique & C:\xampp\php\php.exe artisan ...`.

## État actuel (23/12/2026)
**J1 à J13 du plan sont faits** (socle + design system + admin de base + catalogue boutique/rayon/recherche/tri/filtres + fiche produit + panier + tunnel de commande + enregistrement réel des commandes + suivi + emails + reçu PDF + administration complète + comptes clientes + contenu/contact/légal/404). 176 tests PHPUnit passent, build Vite OK, parcours complet vérifié en HTTP via Apache avec cookie de session : panier → infos → paiement → commande enregistrée en base (référence `CMD-20261223-0001`) → page de confirmation → suivi par référence + téléphone → emails écrits dans le log. L'admin produits a aussi été vérifié en HTTP (liste, filtres, création, édition, export, modèle et import CSV, suppression). La commande et le produit de test ont ensuite été supprimés et le stock restauré. Reste pour J7 : la démo du parcours avec la cliente (à planifier).

### Application (`boutique/`)
- Laravel 12.12.2 (framework 12.78.0), `.env` configuré (MySQL `mixora`, `APP_NAME=MIXORA`, `APP_URL=http://localhost/Projet_Mixora/boutique/public`, timezone `Africa/Porto-Novo`, locale `fr`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `MAIL_MAILER=log`). `config/app.php` lit `APP_TIMEZONE`.
- Migrations (toutes exécutées + seedées) : `users` (+ `phone`, `role`, `is_active`), `addresses`, `categories`, `products`, `product_images`, `zones`, `settings` (clé/valeur JSON, cache), `orders`, `order_items`, `order_status_histories`, `stock_moves`, `pages`, + tables Laravel (cache, jobs, sessions).
- Enums : `UserRole` (client/proprietaire/gestionnaire/lecteur + `can()` permissions), `OrderStatus` (nouvelle/confirmee/preparation/pret/livree/annulee + transitions autorisées), `PaymentStatus`, `PaymentMethod`, `OrderMode`, `StockMoveType`.
- Modèles Eloquent avec relations, casts et scopes (`visible`, `new`, `active`, `ordered`...). `Setting` met en cache toutes les valeurs (`Setting::get/set/setMany`).
- Support : `App\Support\Format` (FCFA, lien WhatsApp), `App\Support\Store` (infos magasin depuis les réglages, partagées aux vues via `AppServiceProvider`).
- Seeders : `SettingSeeder` (magasin, WhatsApp `22990000000` à remplacer, seuils, paiements), `CategorySeeder` (6 rayons), `ZoneSeeder` (3 zones), `PageSeeder` (à propos, FAQ, 4 pages légales avec « [À compléter] »), `AdminUserSeeder` (2 comptes), `ProductSeeder` (14 produits de démo dont 6 nouveautés, 1 rupture, prix barrés).
- Design system Tailwind v4 : `resources/css/app.css` (`@theme` couleurs/polices/ombre `shadow-soft`/rayon `rounded-card`, classes `.form-label`, `.form-input`, `.form-error`, `.link-emerald`).
- Composants Blade : `x-icon` (jeu d'icônes SVG maison), `x-product-card`, `x-ui.button`, `x-ui.input`, `x-ui.textarea`, `x-ui.badge`, `x-ui.card`, `x-ui.alert`, `x-ui.empty-state`, `x-ui.modal` (Alpine, événements `open-modal`/`close-modal`), `x-ui.toast`, `x-ui.pagination`, `x-admin.sidebar`.
- **Layout client** (`resources/views/layouts/client.blade.php`) : bandeau infos, header sticky (menu, logo MIXORA, panier), drawer mobile Alpine, nav bureau, bouton WhatsApp flottant, footer 4 colonnes, bottom nav mobile (Accueil, Boutique, Panier, Compte), bandeau cookies.
- **Accueil** (`resources/views/client/home.blade.php`) : recherche, bannière « Mille envies, une seule adresse. », carte infos (horaires, zones, livraison offerte), 6 rayons avec monogrammes, nouveautés (4 colonnes bureau / 2 mobile), bloc WhatsApp, 3 engagements. Ne montre que les rayons visibles et les produits visibles dont le rayon est visible.
- **Pages J13** : `/contact` (maquette 11 : carte cliquable vers Google Maps, adresse/horaires/téléphone/email, WhatsApp, Appeler/Email, réseaux sociaux si configurés) ; `/pages/{slug}` (À propos, FAQ enrichie des vraies réponses V1, 4 pages légales avec encart « Document de travail » et onglets croisés) ; page **404** personnalisée (maquette 15 : « Cette envie est introuvable », accueil/boutique, recherche) ; bandeau cookies accepter/refuser déjà en place ; liens WhatsApp (header, produit, commande, suivi, contact) et bouton flottant. Plus aucune page provisoire : le parcours cliente est complet (catalogue, panier, commande, suivi, compte) et l'admin aussi.
- **Catalogue J3** (`ShopController`, vue `client/shop/index.blade.php`) : `/boutique` et `/rayon/{slug}` (404 si rayon masqué) ; recherche `q` sur nom + description (LIKE), tri `tri` = nouveautés (nouveautés d'abord puis plus récents) / prix croissant / prix décroissant, filtres rayon (chips + `?rayon=slug` accepté sur `/boutique`), « en stock uniquement » (`stock=1`), prix min/max (`prix_min`, `prix_max`), pagination 20 avec query string conservée ; états vides (recherche, filtres, rayon vide) ; produit épuisé affiché avec badge « Épuisé ». Seuls les produits visibles des rayons visibles sont listés. Lien loupe dans le header vers la recherche (`/boutique#recherche`). Liens des rayons de l'accueil → `/rayon/{slug}`.
- **Fiche produit J4** (`ProductController`, vue `client/products/show.blade.php`) : `/produit/{slug}` (404 si produit ou rayon masqué) ; galerie jusqu'à 5 photos (vignettes Alpine, placeholder « Photo à venir »), badges Nouveau / -X %, prix + ancien prix barré, unité, disponibilité (« En stock (N) » à droite du sélecteur de quantité, « Plus que X en stock » sous le seuil, « Épuisé »), sélecteur de quantité limité au stock (max = stock), bouton « Ajouter au panier » pleine largeur et bande WhatsApp vert clair `variant="whatsapp"` pré-remplie (nom + prix + lien du produit), description, produits similaires du même rayon (en stock, 4 max, sinon section masquée), bloc réassurance. Produit épuisé : non commandable, bouton « Me prévenir sur WhatsApp ».\n- **Conformité maquettes finales** (`maquettes/finales/maquettes-finales-client.html` et `maquettes-finales-admin.html`) : contrôle fait après J4 et écarts corrigés — cartes de l'accueil « Nouveautés » et de « Vous aimerez aussi » sans bouton « Ajouter » (elles mènent à la fiche, comme les maquettes 01 et 03) ; seul le bouton « Ajouter »/« Épuisé » de la grille boutique (maquette 02) reste en ajout rapide. Fiche produit : quantité à gauche + « En stock (N) » à droite, bouton « Ajouter au panier » pleine largeur, bande WhatsApp vert clair (#e2f3ec) comme la maquette 03. Écarts volontaires liés au cahier des charges : filtres prix min/max et « en stock uniquement » (CdC §5.2, absents de la maquette 02), note « Déclinaisons proposées prochainement » à la place des options 50 ml / 100 ml (variantes = V2), bloc réassurance sur la fiche. Écrans 04 à 08 des maquettes cliente réalisés (panier, infos, paiement, confirmation, suivi) ; écrans 09 à 15 (compte, contact, à propos, FAQ, légal, 404) et A3 à A10 de l'admin à réaliser aux jours correspondants en s'appuyant sur ces maquettes.
- **Panier (J4-J5)** : `App\Support\Cart` (clé session `cart` : `[product_id => quantité]` ; `add()` plafonné au stock, `count()`, `has()`, `quantity()`, `setQuantity()` (plafonné au stock, retire si 0), `remove()`, `items()` (une ligne masquée/épuisée reste listée `available = false` et sort du total), `subtotal()`, `clear()`). `POST /panier/ajouter` (`CartController@store`, nom `cart.add`) : valide produit visible + rayon visible (404 sinon), quantité 1–9999, refuse un produit épuisé (flash `error`), ajuste à la limite du stock (flash `warning`). Compteur `cartCount` partagé aux vues (`AppServiceProvider`) et affiché dans le header + bottom nav. Messages flash `success`/`error`/`warning`/`info` affichés en haut du layout client (auto-masqués après 8 s). Cartes produits (`x-product-card`) : lien vers la fiche + bouton « Ajouter » rapide (formulaire POST), mention « Épuisé » sinon.
- **Page panier J5** (`CartController@index`, vue `client/cart/index.blade.php`, `/panier`) : fil d'Ariane, titre « Mon panier (N) », barre de progression « Plus que X pour la livraison offerte » (seuil 25 000, 100 % si atteint), lignes avec vignette, rayon doré, nom (lien fiche), prix, sélecteur de quantité −/＋ et saisie directe (formulaires PATCH, max = stock), bouton suppression, ligne indisponible signalée « Épuisé — à retirer » et exclue du total. Suppression avec annulation : `cart_undo` conservé en session, bandeau « Annuler la suppression » (`POST /panier/restaurer`, remet le produit dans la limite du stock). Estimation de livraison selon la zone active choisie (`?zone=`, Porto-Novo par défaut, offerte dès le seuil), sous-total, code promo réservé V2 (champ désactivé « Bientôt disponible »), total, boutons « Commander » → `/commander` et « Continuer mes achats ». Panier vide : état vide + « Découvrir la boutique » + WhatsApp. Routes : `PATCH /panier/{product}` (`cart.update`, quantité 0 = retrait), `DELETE /panier/{product}` (`cart.remove`), `POST /panier/restaurer` (`cart.restore`).
- **Tunnel de commande J5-J6 (enregistrement réel)** : `Client\CheckoutController` + composant `x-checkout.stepper` (1. Infos / 2. Paiement / 3. Fin) et partiel de récap financier `client/checkout/_recap.blade.php`.
  - `/commander` (`checkout.index`, redirige au panier si panier vide ou 100 % indisponible) : étape 1 (maquette 05) avec nom*, téléphone/WhatsApp* préfixe +229, email facultatif, mode Livraison / Retrait magasin, zone active*, adresse* et repère* si livraison, notes ; pré-remplissage depuis la session ou le compte connecté ; validation en direct Alpine (composant `checkoutForm` dans `app.js`) + validation serveur française ; téléphone normalisé (`Format::normalizePhone` : +229 / 229 / 00229 / espaces acceptés) ; récap latéral recalculé en direct (sous-total, livraison, total). `POST /commander/infos` (`checkout.info`) stocke l'étape 1 en session (`checkout`).
  - `/commander/paiement` (`checkout.payment`, exige l'étape 1) : étape 2 (maquette 06) avec radios des moyens de paiement actifs des réglages et compatibles avec le mode (`in_store` seulement en retrait, `cash_on_delivery` seulement en livraison, PayPal seulement s'il est activé), note « Après validation, un bouton WhatsApp permet de confirmer le paiement avec le magasin », rappel des infos modifiable, récap articles/livraison/total, « Valider la commande ». `POST /commander/paiement` (`checkout.confirm`) valide le moyen choisi puis **enregistre la commande réelle** (J6).
  - `/commander/confirmation` (`checkout.confirmation`, maquette 07 définitive) : « Merci {prénom} ! Commande enregistrée », carte référence `CMD-AAAAMMJJ-XXXX`, mode/adresse, paiement, total, bande WhatsApp « Confirmer le paiement sur WhatsApp » (message pré-rempli avec la référence et le total), « Suivre ma commande » (référence pré-remplie), retour boutique, note email si l'adresse a été laissée. Accès direct sans commande récente : retour à l'accueil avec message.
- **Enregistrement des commandes J6** (`App\Services\CreateOrder`) : dans une transaction, verrou `lockForUpdate` sur les produits relus depuis le panier, plafonnement des quantités au stock réel (message d'ajustement à la cliente), retrait des lignes devenues indisponibles (produit/rayon masqué ou épuisé), zone active obligatoire en livraison, frais selon zone ou retrait gratuit, livraison offerte au seuil. Création `orders` (référence quotidienne `CMD-AAAAMMJJ-XXXX`, `user_id` si connectée, prix figés) + `order_items` (`product_name`, `unit_price`, `qty`, `line_total`), décrément du stock + `stock_moves` (`sortie_commande`, quantité négative), historique initial `order_status_histories` (`nouvelle`), `payment_status` = en attente. Le panier et la session `checkout` sont vidés après succès, `last_order_id` conservé pour la confirmation ; erreur si plus rien n'est commandable (le panier n'est pas vidé). Emails envoyés immédiatement (pas de file d'attente : aucun worker sur hébergement mutualisé) : `NewOrderMail` au magasin et `OrderConfirmationMail` à la cliente si email, vues HTML `mail.new-order` / `mail.order-confirmation`.
- **Suivi de commande J6** (`OrderTrackingController`, vue `client/orders/track.blade.php`, maquettes 08) : `GET /suivre-ma-commande` (formulaire référence + téléphone) et `POST /suivre-ma-commande` (`orders.track.search`) ; recherche par référence exacte + téléphone normalisé (même message si l'un est faux : aucune fuite d'information), frise des statuts (Commande reçue, Confirmée, En préparation, En livraison / Prête au retrait, Livrée / Retirée) avec dates ou « En attente », badge de statut, bandeau annulation, paiement/total, bande WhatsApp « Contacter le magasin ».
- **Reçu PDF J7** (`OrderReceiptController`, vue `pdf/receipt.blade.php`, dompdf via `barryvdh/laravel-dompdf` 3.1) : `GET /commande/{reference}/recu` protégé par le middleware `signed` (URL signée temporaire de 30 jours, jamais de référence seule en clair). Le reçu A4 reprend l'en-tête MIXORA (coordonnées, horaires), référence + date, cliente, livraison ou retrait, articles (prix unitaires figés), sous-total / livraison / total, moyen et statut de paiement. Lien « Télécharger le reçu (PDF) » sur la confirmation et dans le résultat du suivi.
- **Retouches du parcours J7** : la page panier affiche les erreurs de validation des quantités ; une ligne dont le produit ou le rayon a été masqué n'est plus liée à une fiche 404 (vignette et nom sans lien) ; numéros `00229…` normalisés en plus de `+229` / `229` (serveur + validation en direct).
- **Comptes clientes J12** (facultatifs : la commande invité reste le chemin par défaut) : `/compte/connexion` (email **ou téléphone** + mot de passe, « se souvenir de moi », onglets Connexion / Créer un compte, bouton « Continuer sans compte (invitée) »), `/compte/inscription` (nom, email, téléphone facultatif, mot de passe confirmé, lien CGV/confidentialité), mot de passe oublié par email (`MAIL_MAILER=log` en local, routes standard `password.*`), réinitialisation avec jeton. `/compte` (maquette 10) : bonjour + email/téléphone, menu Mes commandes / Mes adresses / Mes informations / Se déconnecter, dernière commande. `/compte/commandes` (liste paginée) et `/compte/commandes/{référence}` (frise des statuts, articles, totaux, livraison, paiement, WhatsApp, reçu PDF signé) : accès limité à ses propres commandes (compte ou même email). `/compte/adresses` : ajout + liste + édition + suppression, zone active facultative. `/compte/informations` : coordonnées et mot de passe. Les commandes invitées passées avec le même email sont rattachées au compte à l'inscription et à la connexion. Le tunnel garde « continuer sans compte ».
- **SEO / Open Graph** : layout client complété (canonical, `og:site_name`, `og:locale`, `og:type`, `og:title`, `og:description`, `og:url`, `og:image` conditionnelle, `twitter:card`). Fiche produit : title « Nom — Rayon | MIXORA », meta description issue de la description, `og:image` = 1re photo.
- **Admin** (`/admin`) : layout avec sidebar vert émeraude (toutes les sections du CdC présentes, filtrées par permission), topbar mobile, toasts, footer. Le mode « boutique ouverte / fermée » des réglages est effectif : bandeau d'information sur le site, bouton « Commander » désactivé au panier et tunnel refusé (le panier est conservé) quand la boutique est fermée.
  - Connexion (`admin/login`) : verrouillage 60 s après 5 échecs (RateLimiter), refus des comptes client/inactifs, « se souvenir de moi », déconnexion.
  - Tableau de bord : 8 KPI (nouvelles commandes, commandes du jour, CA jour/mois, panier moyen, produits en ligne, stock faible, ruptures), dernières commandes, stock à surveiller, produits les plus vendus, raccourcis — avec états vides.
  - Rayons : liste (tableau bureau + cartes mobile), pagination 15, création, modification (nom, ordre, visibilité, image 2 Mo max stockée dans `storage/app/public/categories`), suppression avec modale de confirmation ; suppression bloquée si des produits y sont rattachés ; slug conservé en modification.
  - Produits (J8, maquettes A5/A6) : liste avec recherche (nom/slug), filtres rayon et statut (visible, masqué, rupture, stock faible, nouveauté), pagination 15 ; badges stock (rupture rouge / stock faible doré / stock OK) et visibilité ; création/modification avec photos multiples (5 max, JPG/PNG/WebP 2 Mo, suppression et aperçu), nom, rayon, prix, ancien prix (barré si supérieur), stock, unité (suggestions), description, slug (auto depuis le nom si vide ; conservé en modification si vide), toggles visible/nouveauté, emplacement variantes V2 ; masquer/afficher en un clic ; duplication (copie masquée avec photos) ; suppression (bloquée si le produit figure dans une commande, photos effacées sinon) ; import CSV (modèle fourni, rayon par nom ou slug, lignes en erreur listées, doublons ignorés) et export CSV (format du CdC §21). Permission `manage-products`.
  - Commandes (J9, maquettes A3/A4) : liste avec recherche (référence, nom, téléphone), filtre statut, période (du/au), pagination 20 et export CSV au format du CdC §21 ; détail avec cliente (téléphone, email, compte si connectée), adresse/repère, notes de la cliente, articles + totaux, paiement (marquer reçu / remettre en attente), historique des statuts (auteur et note), changement de statut autorisé avec note et email à la cliente, note interne (colonne `orders.internal_note`, jamais visible côté cliente), WhatsApp à la cliente, reçu PDF imprimable et annulation avec motif (stock remis + `stock_moves` de type annulation + historique). Permissions : `view-orders` (tous les admins), `manage-orders` (propriétaire/gestionnaire), `export` (propriétaire/gestionnaire).
  - Zones de livraison (J10) : liste (frais, nombre de commandes, statut), création/modification (nom unique, frais FCFA, zone active), activation/désactivation en un clic, suppression bloquée si des commandes y sont rattachées, rappel du seuil de livraison offerte (modifiable dans les réglages). `manage-zones` : propriétaire et gestionnaire.
  - Mon mot de passe (J10) : chaque admin peut changer son propre mot de passe (mot de passe actuel exigé, confirmation, 8 caractères minimum), lien dans la barre latérale.
  - Clientes (J11, maquette A8) : liste des comptes clientes (recherche nom/email/téléphone, nombre de commandes et total dépensé hors annulées), fiche cliente (coordonnées, adresses, historique des commandes avec liens vers le détail, total dépensé et panier moyen), lien WhatsApp. `view-customers` : propriétaire et gestionnaire.
  - Administrateurs (J11) : liste des comptes admin (rôle, statut, badge « Vous »), invitation (nom, email, téléphone, rôle, actif, mot de passe initial), modification (rôle, statut, mot de passe facultatif), activation/désactivation. Garde-fous : impossible de changer son propre rôle ou de désactiver son compte, et il doit toujours rester un propriétaire actif. `manage-admins` : propriétaire uniquement.
  - Tableau de bord : KPI déjà calculés sur les données réelles (commandes, ventes du jour/mois, panier moyen, stock, top produits) et vérifiés par test ; les dernières commandes mènent à leur détail.
  - Réglages du magasin : identité, contact/WhatsApp, adresse/horaires/boutique ouverte, seuils livraison offerte & stock faible, moyens de paiement, réseaux sociaux. Validation FR, cache invalidé à l'enregistrement.
  - Permissions : propriétaire = tout ; gestionnaire = dashboard + rayons (403 sur réglages) ; lecteur = dashboard seulement (403 ailleurs) ; cliente = renvoyée au login admin.
- `public/storage` lié à `storage/app/public` (`php artisan storage:link`).
- Tests (`tests/Feature/`) : `HomeTest`, `AdminAuthTest`, `AdminAccessTest`, `AdminCategoryTest`, `AdminProductTest`, `AdminOrderTest`, `AdminZoneTest`, `AdminPasswordTest`, `AdminCustomerTest`, `AdminAdminUserTest`, `AdminSettingsTest`, `ShopTest`, `ProductPageTest`, `CartTest`, `CartPageTest`, `CheckoutTest`, `CheckoutOrderTest`, `OrderTrackingTest`, `OrderReceiptTest`, `ShopClosedTest`, `AccountAuthTest`, `AccountAreaTest`, `ContentPageTest` — **176 passed**. `phpunit.xml` : SQLite mémoire, `APP_URL=http://localhost`.
- `boutique/README.md` réécrit (installation, comptes, rôles, structure, commandes).

### Comptes et URL
- Site cliente : `http://localhost/Projet_Mixora/boutique/public`
- Administration : `http://localhost/Projet_Mixora/boutique/public/admin`
- Propriétaire : `irene@mixora.bj` / `Mixora2026!` (Irène TOMEGAH)
- Gestionnaire : `gestion@mixora.bj` / `Mixora2026!`
- ⚠️ Comptes et mot de passe de démonstration : à changer avant toute mise en ligne.

### Commandes utiles
```bat
cd C:\xampp\htdocs\Projet_Mixora\boutique
C:\xampp\php\php.exe artisan migrate:fresh --seed --force
C:\xampp\php\php.exe artisan test
C:\xampp\php\php.exe artisan storage:link
npm run build
```
(Si `npm run build` ne reflète pas une modification : relancer `npm run build` ; en dev `npm run dev`.)

## Documents livrés
- `docs\CAHIER_DES_CHARGES.md` : cahier des charges complet.
- `docs\JOURNAL_SESSION.md` : ce journal.
- `maquettes\wireframes-client-mobile.html`, `wireframes-admin-mobile.html`, `MAQUETTES.md`, `bmml\` (24 wireframes), `finales\maquettes-finales-client.html` / `-admin.html`, `parcours-commande.txt` + PDF, `PLAN_DEVELOPPEMENT_V1.txt` + PDF.

## Plan de développement V1 (20 jours ouvrés)
- J1-J2 socle Laravel + design system + admin de base — **FAIT**
- J3 accueil et boutique (grille, rayon, recherche, tri, filtres, pagination 20) — **FAIT**
- J4 fiche produit (galerie, quantité, similaires, ajout panier session, WhatsApp, SEO/OG) — **FAIT**
- J5 panier + tunnel de commande (interface : panier, infos, paiement, aperçu) — **FAIT**
- J6 enregistrement des commandes + confirmation + suivi + emails (jalon J7 en fin de J7) — **FAIT**
- J7 retouches du parcours + reçu PDF — **FAIT** (démo cliente à planifier)
- J8 admin produits (liste, création/édition, photos, masquer/supprimer/dupliquer, import/export CSV) — **FAIT**
- J9 admin commandes (liste, filtres, export, détail, statuts + email, annulation stock, note interne, reçu PDF) — **FAIT**
- J10 admin zones + réglages (zones de livraison, boutique ouverte/fermée effective, mot de passe) — **FAIT**
- J11 clientes, administrateurs et KPI réels — **FAIT** (JALON J11 : administration complète)
- J12 comptes clientes (inscription, connexion, mot de passe oublié, mon compte, adresses, commandes) — **FAIT**
- J13 contenu, contact, légal, 404 (FAQ enrichie) — **FAIT**
- J14 paiements, emails, PDF (jalon J14)
- J15 qualité, sécurité, tests
- J16 contenus réels + recette interne
- J17 recette cliente 1
- J18 corrections + polissage UX
- J19 performance + compatibilité
- J20 mise en ligne + formation + livraison

## Démo cliente (J7, à planifier)
Parcours à montrer sur `http://localhost/Projet_Mixora/boutique/public` :
1. Accueil → rayon Beauté → fiche produit → quantité → « Ajouter au panier ».
2. Panier : modifier la quantité, retirer puis « Annuler la suppression », changer la zone pour voir les frais estimés, la barre « livraison offerte ».
3. « Commander » : infos (essayer le retrait magasin), paiement (montrer que seuls les moyens actifs apparaissent), validation.
4. Confirmation : référence, bouton WhatsApp pré-rempli, reçu PDF.
5. « Suivre ma commande » avec la référence et le téléphone : frise des statuts, reçu PDF, contact WhatsApp.
6. Admin : connexion propriétaire, tableau de bord, rayons, réglages (montrer qu'un changement de seuil ou de moyen de paiement se répercute sur le site).

## Prochaines étapes (J14)
1. Paiements : vérifier le flux des moyens actifs (MTN MoMo, Celtis Money, à la livraison, en magasin ; PayPal seulement si confirmé) et les instructions WhatsApp.
2. Emails : passer au SMTP réel quand la cliente fournit ses accès, gabarits confirmation / statut / nouvelle commande déjà en place, éventuellement file d'attente si un worker est disponible.
3. PDF : documents reçus (client + admin) déjà en dompdf ; ajouter le modèle d'impression définitif si besoin.
4. Envisager un `ProductImage` de démo / visuels placeholder pour les 14 produits actuels (actuellement « Photo à venir »).
5. Faire relire les contenus des pages légales et de la FAQ par la cliente.

## Points en attente avec la cliente
- PayPal faisable ? ; qui gère produits/prix (Q17 vs Q46) ; nombre d'admins ; logo/photos/textes ; numéro WhatsApp réel et adresse exacte du magasin ; budget ; date cible ; RCCM/IFU/TVA ; nom de domaine (.bj ou .com) ; textes légaux à valider.

## Pour reprendre
Lire ce fichier puis ouvrir `boutique/README.md`. Lancer `git log --oneline` à la racine. Prochain lot : **J14 — paiements, emails et PDF**.
