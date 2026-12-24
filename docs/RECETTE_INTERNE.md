# MIXORA - Recette interne V1

Date : 23/12/2026 - à relire avec la cliente pour la recette officielle (J17).

Ce document suit le plan de tests du cahier des charges (§23) : d'abord ce qui est vérifié
automatiquement, puis la recette manuelle à faire ensemble, puis ce qui manque encore.

## 1. Tests automatisés (PHPUnit) - VERT

Commande : `cd boutique` puis `C:\xampp\php\php.exe artisan test`

**200 tests, 1 387 assertions - tous verts** (base SQLite en mémoire, migrations + seeders complets).

| Exigence du CdC (§23) | Couverture |
|---|---|
| Création de commande : stock suffisant, insuffisant, prix figés, référence unique | `CheckoutOrderTest` (création réelle, ajustement de stock, prix figés, séquence `CMD-AAAAMMJJ-XXXX`, double soumission) |
| Annulation : stock remis | `AdminOrderTest` (annulation admin avec `stock_moves` et historique) |
| Frais de livraison par zone et livraison offerte au seuil | `CheckoutTest`, `CheckoutOrderTest`, `CartPageTest` |
| Droits des rôles admin | `AdminAccessTest`, `AdminProductTest`, `AdminOrderTest`, `AdminZoneTest`, `AdminCustomerTest`, `AdminAdminUserTest` |
| Parcours et pages clientes | `HomeTest`, `ShopTest`, `ProductPageTest`, `CartTest`, `CartPageTest`, `CheckoutTest`, `CheckoutOrderTest`, `OrderTrackingTest`, `OrderReceiptTest`, `AccountAuthTest`, `AccountAreaTest`, `ContentPageTest`, `ShopClosedTest` |
| Administration | `AdminAuthTest`, `AdminCategoryTest`, `AdminProductTest`, `AdminOrderTest`, `AdminZoneTest`, `AdminPasswordTest`, `AdminCustomerTest`, `AdminAdminUserTest`, `AdminSettingsTest` |
| Produit en rupture (stock 0) : masqué du site, réapparaît au réapprovisionnement | `ShopTest`, `ProductPageTest`, `SitemapTest`, `CartTest`, `CartPageTest`, `AdminProductTest` |

## 2. Vérifications HTTP réelles (Apache + MySQL) - FAIT

Parcours joués sur `http://localhost/Projet_Mixora/boutique/public` avec un vrai cookie de session :

- [x] Toutes les pages publiques répondent (accueil, boutique avec recherche/tri, rayon, fiches produit, panier, suivi, contact, 4 pages légales, à propos, FAQ, connexion/inscription/mot de passe oublié) et la 404 personnalisée.
- [x] Produit en rupture (stock 0) : disparaît de l'accueil, de la boutique, des rayons, de la recherche, du sitemap et des « Vus récemment » ; fiche en 404, aucune mention « Épuisé » ; réapparaît dès que le stock repasse à 1 (vérifié en HTTP sur « Baume à lèvres », puis stock remis à 0).
- [x] Panier : ajout, quantité modifiée, suppression puis « Annuler la suppression », estimation par zone, livraison offerte au seuil.
- [x] Commande complète : infos (validation en direct + serveur), paiement, enregistrement réel en base, référence `CMD-20261223-0001`, page de confirmation, suivi par référence + téléphone, reçu PDF.
- [x] Emails écrits dans le log (confirmation, bienvenue, réinitialisation en français) - `MAIL_MAILER=log` en local.
- [x] Compte cliente : inscription, espace Mon compte, adresse, informations, déconnexion, reconnexion par téléphone.
- [x] Admin : connexion, tableau de bord, rayons, produits (import/export CSV compris), commandes, zones, réglages, mot de passe.
- [x] Journal d'activité admin écrit (`storage/logs/admin-AAAA-MM-JJ.log`).
- [x] Sauvegarde Windows testée (`boutique/scripts/backup.bat` → base + uploads dans `%USERPROFILE%\mixora-backups`).
- [x] Visuels de démonstration : 14 visuels WebP servis en HTTP (`storage/products/demo-{slug}.webp`), fiche produit avec `og:image`, plus de « Photo à venir » sur le catalogue de démo (rattachés par `ProductSeeder`, rejouable sans doublon).

## 3. Recette manuelle à faire (navigateur, mobile + bureau)

- [ ] Parcours invité complet : produit → panier → infos → paiement → confirmation → suivi.
- [ ] Parcours avec compte : inscription → commande → commande visible dans Mon compte → adresses.
- [ ] Panier : modification de quantité, suppression + annulation, produit masqué, produit passé en rupture (stock 0) pendant qu'il est dans le panier.
- [ ] Livraison vs retrait magasin (frais, zone, adresse obligatoire ou non).
- [ ] Suivi : référence + téléphone corrects / incorrects ; reçu PDF.
- [ ] Email reçu (log local, puis SMTP réel), bouton WhatsApp correct (message pré-rempli).
- [ ] Admin : changer le statut d'une commande, ajouter une photo produit, exporter le CSV, annuler une commande (stock remis).
- [ ] Affichage mobile (petit écran) et connexion lente - à refaire en J19.
- [ ] Boutique ouverte / fermée (réglage) : bandeau et blocage du tunnel.

## 4. Contenus et accès à fournir par la cliente (bloquants pour la mise en ligne)

- [ ] Numéro WhatsApp réel et adresse exacte du magasin (aujourd'hui : `22990000000`, « Porto-Novo, Bénin »).
- [ ] Horaires définitifs et zones / frais de livraison réels.
- [ ] Photos, prix et descriptions des produits réels (ou CSV fourni).
- [ ] Logo et textes de la boutique (nom, slogan).
- [ ] RCCM / IFU / TVA et textes légaux validés (mentions, CGV, confidentialité, retours).
- [ ] Accès SMTP pour les emails, et décision sur PayPal (possible ou non au Bénin).
- [ ] Nom de domaine et hébergement, date de mise en ligne souhaitée.

## 5. Points techniques en attente

- SMTP réel non testé (log local) ; PayPal inactif tant que la cliente n'a pas confirmé.
- Hébergement, HTTPS et document root `/public` : à faire à la mise en ligne (J20).
- Comptes de démonstration (`irene@mixora.bj` / `gestion@mixora.bj`) : mot de passe défini par `ADMIN_DEMO_PASSWORD` dans `boutique/.env` (jamais écrit dans le code) ; à changer avant toute mise en ligne (le seeder refuse l'ancien mot de passe de démonstration en production).
- Visuels produits : les 14 produits de démonstration ont un visuel illustré de démonstration (WebP 1200×900, mention « Visuel de démonstration ») à remplacer par les photos réelles de la cliente (upload dans l'admin, suppression du visuel `demo-…`).

## 6. Conclusion

- Automatique et HTTP : conforme aux critères testables aujourd'hui.
- Recette manuelle et contenus réels : en attente de la cliente (J16-J17).
