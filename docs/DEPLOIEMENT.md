# MIXORA - Mise en ligne (J20)

Guide de déploiement de la boutique sur un hébergement mutualisé classique (Apache + PHP + MySQL).
À adapter selon le panneau de l'hébergeur (cPanel, Plesk…).

## 1. Prérequis de l'hébergement

- PHP **8.2+** avec : `pdo_mysql`, `mbstring`, `openssl`, `gd` (avec WebP), `intl`, `zip`, `fileinfo`, `curl`.
- MySQL / MariaDB (base `mixora`, utf8mb4).
- Apache avec `mod_rewrite`, `mod_deflate`, `mod_headers` (compression et cache configurés dans `public/.htaccess`), HTTPS (certificat SSL).
- Le **document root du site doit pointer sur `boutique/public`** (jamais sur la racine de `boutique/`).
  Si l'hébergeur ne le permet pas : mettre `boutique/` hors du dossier public et envoyer le contenu de
  `boutique/public` dans `public_html`, en ajustant le chemin dans `public/index.php` (non recommandé - demander à l'hébergeur).
- Accès FTP/SSH, cron.
- Node.js n'est pas nécessaire en ligne si les assets sont déjà compilés en local (`npm run build` puis envoi de `public/build`).

## 2. Avant d'envoyer (avec la cliente)

- [ ] Contenus réels saisis : produits, WhatsApp, adresse, horaires, zones et frais, textes légaux.
- [ ] `APP_ENV=production` et `APP_DEBUG=false` vérifiés dans `.env` (aucune trace d'erreur ne doit s'afficher en ligne).
- [ ] Comptes de démonstration remplacés : nouveaux emails + mots de passe forts pour les admins, suppression/desactivation des comptes inutiles.
- [ ] `ADMIN_DEMO_PASSWORD` dans `.env` : mot de passe fort (ou retiré après création des comptes) ; le seeder refuse un mot de passe vide et refuse l'ancien mot de passe de démonstration en production.
- [ ] Accès SMTP fournis (host, port, utilisateur, mot de passe, chiffrement) et testés.
- [ ] Décision PayPal : activer dans Réglages seulement si la cliente peut vraiment l'utiliser.
- [ ] Nom de domaine et certificat HTTPS prêts.

## 3. Configuration `.env` de production

Repartir de `.env.example` et renseigner :

```ini
APP_NAME=MIXORA
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...            # php artisan key:generate
APP_URL=https://votredomaine.com

APP_TIMEZONE=Africa/Porto-Novo
APP_LOCALE=fr

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=...              # fournis par l'hébergeur
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587            # 465 avec MAIL_SCHEME=smtps
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_SCHEME=null         # STARTTLS automatique en 587 ; "smtps" pour le port 465
MAIL_FROM_ADDRESS="contact@mixora.bj"
MAIL_FROM_NAME="${APP_NAME}"

# Uniquement si des seeders sont lancés en production : mot de passe fort des
# comptes admins de démonstration (un mot de passe vide ou l'ancien mot de passe
# de démonstration est refusé par AdminUserSeeder en production).
ADMIN_DEMO_PASSWORD=...
```

> `APP_DEBUG=false` est indispensable en ligne ; `APP_URL` doit être l'adresse HTTPS exacte (les liens des emails et des reçus signés en dépendent).
> Vérification rapide : avec `APP_ENV=production` et `APP_DEBUG=false`, une URL inexistante affiche la page 404 personnalisée, jamais une trace d'erreur Laravel.

## 4. Envoi et installation

```bash
# 1. Envoyer boutique/ (hors storage/logs et vendor si installé en ligne)
# 2. Installer les dépendances de production
composer install --no-dev --optimize-autoloader

# 3. Base de données
php artisan migrate --force

# 4. Lien des images uploadées
php artisan storage:link

# 4 bis. Vignettes WebP 480/960 px des images déjà en ligne (sans effet sur celles déjà générées)
php artisan images:variants

# 5. Permissions (Linux)
chmod -R ug+rwx storage bootstrap/cache

# 6. Cache de production (après chaque modification de .env ou de code)
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 7. Assets front (si pas déjà compilés) : npm ci && npm run build
```

## 5. Cron

```cron
# Sauvegarde quotidienne (base + images), voir boutique/scripts/backup.sh
0 2 * * * /home/USER/boutique/scripts/backup.sh >> /home/USER/backup.log 2>&1
```

Pas de file d'attente à faire tourner : les emails partent immédiatement (choix assumé sur mutualisé).

## 6. Tests après déploiement

- [ ] Page d'accueil en HTTPS, images et styles chargés.
- [ ] Compression et cache actifs : `curl -I -H "Accept-Encoding: gzip" https://votredomaine.com/build/assets/<fichier>.css` doit renvoyer `Content-Encoding: gzip` et `Cache-Control: public, max-age=31536000, immutable` (sinon activer `mod_deflate`/`mod_headers` chez l'hébergeur).
- [ ] Commande test réelle (produit de test ou vraie petite commande) : confirmation + référence.
- [ ] Email reçu par la cliente ET par le magasin (sinon vérifier SMTP).
- [ ] Reçu PDF téléchargeable depuis la confirmation et le suivi.
- [ ] WhatsApp : boutons avec le bon numéro.
- [ ] Administration : connexion, produit modifié, commande visible, export CSV.
- [ ] Suivi de commande avec la référence testée.
- [ ] Sauvegarde cron lancée une fois à la main, fichiers présents.
- [ ] 404 personnalisée et pages légales.

## 7. Sécurité finale

- [ ] HTTPS forcé (redirection http → https).
- [ ] `APP_ENV=production` et `APP_DEBUG=false` vérifiés (`.env`), `.env` non accessible en ligne.
- [ ] Comptes de démo supprimés ou mots de passe changés ; `AdminUserSeeder` refuse l'ancien mot de passe de démonstration en production.
- [ ] `storage/` et `boutique/` non accessibles depuis le web (document root = `public`).
- [ ] Sauvegardes testées (restauration comprise).
- [ ] Accès admin/BDD transmis à la cliente de façon sûre (gestionnaire de mots de passe).

## 8. Rollback

Avant chaque mise à jour : sauvegarde (voir §5) + conserver l'ancienne archive du code.
En cas de problème : restaurer la base (`gunzip < db-....sql.gz | mysql -u ... mixora`), remettre les fichiers et
`php artisan optimize:clear`.
