# CAHIER DES CHARGES - Site e-commerce MIXORA

Version 1.0 - document de référence pour le développement
Client : MIXORA (Irène Vignalé TOMEGAH - van Mierlo, fondatrice)
Lieu : Porto-Novo, Bénin
Prestataire : développement du site et de l'administration

---

## 1. Contexte et objectifs

MIXORA est une boutique physique de produits divers (cosmétiques, maison, cuisine, électro, kids, mode) à Porto-Novo. La cliente veut un site e-commerce complet : boutique en ligne avec paiement, et un tableau de bord pour gérer produits, stocks, commandes et clientes.

Objectifs :
- Vendre en ligne partout au Bénin (Porto-Novo, Cotonou, autres villes) et compléter la vente en magasin.
- Permettre à la cliente de gérer son catalogue elle-même.
- Mobile d'abord : la majorité des clientes achète depuis un téléphone.
- Français uniquement en V1.

Références de la cliente (questionnaire REF-261218-C26E3) :
- Cliente MIXORA, 6 rayons : BEAUTÉ, MAISON, CUISINE, ÉLECTRO, KIDS, MODE.
- Magasin + en ligne, retrait en magasin ET livraison.
- Paiements : MTN MoMo, Celtis Money, PayPal (+ à la livraison, en magasin).
- Fonctions : comptes clients, bouton WhatsApp. Pas de newsletter, avis ou promo demandés en V1.
- Horaires : 08h - 21h.
- Budget, date de mise en ligne et contenus : non renseignés (à fixer, voir §14).

## 2. Acteurs et rôles

| Acteur | Rôle |
|---|---|
| Visiteuse | Parcourt le catalogue, peut commander sans compte |
| Cliente | Compte créé : adresses, historique de commandes |
| Administratrice propriétaire | Irène : accès total, réglages, administrateurs |
| Gestionnaire boutique | Commandes, produits, rayons ; pas de réglages sensibles |
| Lecteur (option) | Consultation seule du tableau de bord |

## 3. Périmètre

### 3.1 V1 (obligatoire pour la mise en ligne)
Boutique cliente complète (catalogue, panier, commande, suivi, comptes, pages légales) + administration complète (produits, rayons, commandes, zones de livraison, clientes, réglages, administrateurs) + paiements (mobile money manuel confirmé par WhatsApp, PayPal si vérifié) + email de confirmation.

### 3.2 V2 (après validation)
Variantes produit, codes promo, avis clients, favoris, newsletter, anglais, paiement 100 % automatique via agrégateur, statistiques avancées, PWA avancée.

### 3.3 Hypothèses par défaut (à confirmer si la cliente change d'avis)
- Devise unique : FCFA. Prix TTC affichés.
- 2 comptes admin au départ (propriétaire + gestionnaire), droits gérés par rôles.
- Frais de livraison par défaut : Porto-Novo 1 000, Cotonou 1 500, autres villes 3 000 FCFA ; livraison offerte dès 25 000 FCFA (modifiable dans Réglages).
- Paiement V1 : la commande est enregistrée, la cliente confirme le paiement (MoMo/Celtis/PayPal) par WhatsApp ; l'admin passe la commande à « Confirmée ».
- PayPal : affiché seulement si la cliente confirme pouvoir le recevoir au Bénin (contrainte bancaire locale).
- Photos produits et logo fournis par la cliente (actuellement indisponibles).
- Langue : français. Anglais en V2.

## 4. Charte graphique et UX

- Couleurs : vert émeraude (#0F6B5C), doré (#C9A227), blanc, fond crème (#F7F5EF).
- Style : moderne, premium, chaleureux, artisanal (réponses Q39).
- Typographie : titres sérif élégants, texte sans-sérif lisible.
- Mobile d'abord : cibles tactiles >= 44 px, images compressées, chargement rapide (connexion lente au Bénin).
- Logo : à créer si la cliente ne fournit rien (rayons avec monogrammes en attendant).
- Maquettes de référence : `maquettes\finales\maquettes-finales-client.html` et `maquettes-finales-admin.html` ; basses fidélités `maquettes\wireframes-*.html`.

## 5. Spécifications fonctionnelles - site cliente

### 5.1 Accueil
- Bannière (image + slogan « Mille envies, une seule adresse. »).
- Grille des 6 rayons (image/monogramme + nom).
- Nouveautés et produits populaires (limite configurable).
- Bouton WhatsApp, horaires et adresse.
- Barre de recherche accessible depuis toutes les pages.

### 5.2 Catalogue
- Boutique globale et page par rayon.
- Tri : nouveautés, prix croissant, prix décroissant, populaires (V2).
- Filtres : rayon, prix min/max, en stock seulement.
- Recherche par nom / description (LIKE, V2 : plein texte).
- Pagination 20 produits.
- Produit masqué ou épuisé : affiché avec mention « Épuisé », non commandable.

### 5.3 Fiche produit
- Galerie photos (jusqu'à 5), nom, rayon, prix, ancien prix barré si renseigné.
- Stock disponible, quantité (max = stock).
- Description riche, bouton WhatsApp avec le nom du produit pré-rempli.
- Produits similaires du même rayon.
- Emplacement variantes prévu (affiché en V2).

### 5.4 Panier
- Persistant en session, conservé pour invitée et cliente.
- Ajout, modification de quantité, suppression.
- Totaux : sous-total, frais de livraison estimés selon la zone, total.
- Code promo : emplacement réservé, actif en V2.
- Panier vide : message + bouton boutique.

### 5.5 Commande (checkout)
- Étape 1 - Informations : nom complet (obligatoire), téléphone/WhatsApp (obligatoire, indicatif +229), email (optionnel mais recommandé), mode réception (livraison par zone OU retrait magasin), adresse (quartier, repère ; obligatoire si livraison), notes livreur.
- Étape 2 - Paiement : MTN MoMo, Celtis Money, PayPal (si actif), à la livraison, en magasin (si retrait). Message : le paiement est confirmé par WhatsApp avec le magasin.
- Étape 3 - Confirmation : référence CMD-AAAAMMJJ-XXXX, récap, bouton WhatsApp de confirmation de paiement, lien de suivi, email de confirmation.
- Invitée : commande possible sans compte ; option « créer un compte » proposée en fin de commande.
- Une commande par checkout ; stock décrémenté à la création (remis si annulation).

### 5.6 Suivi
- Recherche par référence + téléphone utilisé.
- Affichage du statut sous forme de timeline (reçue, confirmée, préparation, livraison, livrée) et bouton WhatsApp.
- Message « commande introuvable » sinon.

### 5.7 Comptes clientes
- Inscription (nom, téléphone, email, mot de passe) et connexion.
- Mot de passe oublié par email.
- Mon compte : mes commandes (liste + détail), mes adresses (CRUD), mes informations (édition), déconnexion.

### 5.8 Pages de contenu
- Contact : carte Google Maps, adresse, horaires 08h-21h, téléphone, email, WhatsApp, réseaux (Instagram, Facebook, TikTok).
- À propos (histoire, fondatrice).
- FAQ.
- Mentions légales, CGV, politique de confidentialité, retours/remboursements + bandeau cookies (accepter/refuser, mémorisé).
- Page 404 + cookie.

### 5.9 Éléments globaux
- Header : menu drawer, logo, panier avec compteur.
- Drawer : Accueil, Boutique, Nos rayons, Promotions (V2), Suivre ma commande, Mon compte, Contact, À propos, FAQ, WhatsApp.
- Bottom nav mobile : Accueil, Boutique, Panier, Compte.
- Footer : adresse, horaires, liens légaux, réseaux, WhatsApp.
- Bouton WhatsApp flottant.

## 6. Spécifications fonctionnelles - administration

### 6.1 Connexion et sécurité
- Login / mot de passe, verrouillage temporaire après 5 échecs.
- Premier accès : création du mot de passe propriétaire.
- Rôles : propriétaire, gestionnaire, lecteur (permissions par rôle).
- Déconnexion, changement de mot de passe.

### 6.2 Tableau de bord
- KPI : nouvelles commandes, ventes du jour/7 jours/mois, panier moyen, produits en stock faible (< seuil), top produits.
- Dernières commandes, alertes stock, raccourcis (+ produit, + zone).

### 6.3 Commandes
- Liste : filtres par statut, période, recherche (réf., nom, téléphone, email), pagination, export CSV.
- Détail : articles, totaux, cliente, adresse, mode, paiement, statut, historique.
- Actions : changer le statut, note interne, WhatsApp cliente, imprimer reçu / facture PDF, annuler (remet en stock).
- Statuts : Nouvelle → Confirmée → En préparation → Prête / en livraison → Livrée / retirée ; Annulée.
- Notifications : email à la cliente à chaque commande et changement important ; copie au magasin.

### 6.4 Produits
- CRUD complet : photos multiples, nom, rayon, prix, ancien prix, stock, unité, description, visible, nouveauté, slug.
- Import / export CSV (modèle fourni).
- Actions rapides : masquer, dupliquer, réapprovisionner.
- Historique des mouvements de stock (entrée, sortie commande, annulation, correction).

### 6.5 Rayons
- CRUD : nom, image, ordre, visible. Suppression impossible si produits associés.

### 6.6 Zones de livraison
- CRUD : nom, frais, active. Seuil de livraison offerte, option retrait magasin.

### 6.7 Clientes
- Liste (nom, email, téléphone, nb commandes, total dépensé), détail, historique.

### 6.8 Réglages
- Infos magasin (nom, adresse, horaires, WhatsApp, email), zones et frais, moyens de paiement activés, pages légales, seuil livraison offerte, mode boutique ouverte/fermée, mot de passe.

### 6.9 Administrateurs
- Inviter un admin, assigner un rôle, désactiver un admin.

## 7. Règles de gestion

1. Toute commande génère une référence unique CMD-AAAAMMJJ-XXXX.
2. Stock décrémenté à la commande ; annulation ou remboursement remet le stock.
3. Un produit à stock 0 n'est pas commandable.
4. Les frais de livraison dépendent de la zone choisie ; retrait magasin = gratuit.
5. Livraison offerte si sous-total >= seuil configuré.
6. Le prix est figé au moment de la commande (lignes de commande, pas juste le lien produit).
7. Une commande « à la livraison » est marquée « paiement à la livraison » ; l'admin la confirme à la remise.
8. Email obligatoire pour créer un compte ; téléphone obligatoire pour commander.
9. Suppression de compte cliente : anonymisation des commandes conservées (obligation comptable).
10. Les images sont redimensionnées à l'upload (max 1600 px) et stockées hors base.

## 8. Paiements et livraison (Bénin)

- Mobile money : MTN MoMo, Celtis Money. V1 : paiement hors ligne + confirmation WhatsApp, statut de paiement géré par l'admin. V2 : agrégateur (FedaPay, KkiaPay ou PayDunya) avec webhooks.
- PayPal : à intégrer seulement si la cliente peut recevoir des paiements au Bénin (à vérifier localement).
- À la livraison (espèces) et en magasin : autorisés.
- Livraison : zones Porto-Novo / Cotonou / autres villes, transporteur « novi voyage » + livreur propre du magasin ; le magasin prépare les colis.
- Retrait magasin : gratuit, adresse et horaires affichés.

## 9. Modèle de données (MySQL)

| Table | Champs principaux |
|---|---|
| users | id, name, phone, email, password, role (client/admin), is_active, timestamps |
| addresses | id, user_id, label, city, zone_id, street, landmark, phone |
| categories | id, name, slug, image, sort_order, is_visible |
| products | id, category_id, name, slug, price, old_price, stock, unit, description, is_visible, is_new, timestamps |
| product_images | id, product_id, path, sort_order |
| product_variants (V2) | id, product_id, name, price_delta, stock |
| zones | id, name, fee, is_active |
| settings | key, value (JSON) |
| orders | id, reference, user_id (nullable), customer_name, phone, email, mode (delivery/pickup), zone_id, address, notes, subtotal, delivery_fee, total, payment_method, payment_status, status, timestamps |
| order_items | id, order_id, product_id, product_name, unit_price, qty, line_total |
| stock_moves | id, product_id, qty, type, ref_order_id, note, created_at |
| promos (V2) | id, code, type, value, starts_at, ends_at, min_total, max_uses |
| reviews (V2) | id, product_id, user_id, rating, comment, is_approved |
| pages | id, slug, title, content (mentions, CGV, confidentialité, retours) |
| newsletter (V2) | id, email, created_at |

## 10. Stack technique et architecture

- Laravel (version courante), PHP 8.2+, MySQL 8, Blade + Tailwind CSS, Alpine.js.
- Admin : Filament (ou admin Laravel maison) avec rôles (spatie/laravel-permission ou policies).
- Emails : SMTP (email transactionnels Laravel).
- Files de traitement : files database (emails, génération PDF).
- PDF : dompdf ou équivalent (facture, reçu).
- Images : stockage `storage/app/public`, lien symbolique public, redimensionnement.
- Paiements V1 : aucun appel API obligatoire ; V2 : service dédié `PaymentService` avec webhooks.
- Architecture : MVC, services pour commandes / paiements / notifications, Form Requests pour validation, policies pour droits, tests Pest / PHPUnit sur la création de commande et les règles de stock.
- Convention de nommage : français pour l'interface, anglais pour le code.
- Hébergement : mutualisé PHP 8.2+ MySQL (document root sur /public) ou VPS ; HTTPS obligatoire ; domaine .bj ou .com à réserver.

## 11. Sécurité, performances, sauvegardes, SEO

- CSRF, validation systématique, protections XSS et SQL (ORM), rate limiting login, hachage des mots de passe, uploads contrôlés (types / tailles).
- 2FA admin : V2.
- Performances : images compressées WebP, cache de vues, requêtes paginées, chargement différé des images.
- Sauvegardes : quotidiennes de la base + uploads, conservation 14 jours (automatisée via cron ou script).
- SEO technique : titres / meta par page, sitemap, URLs propres, balises Open Graph (même si SEO « plus tard » selon la cliente).
- Journal des erreurs et activité admin.

## 12. Contenus et médias

À fournir par la cliente : logo (ou création), photos produits, textes produits, informations légales (RCCM/IFU), numéro WhatsApp, adresse exacte, liens réseaux sociaux, photos magasin.
À produire par le prestataire : design, textes des pages légales (à relire par la cliente), textes de base (À propos, FAQ) à valider.

## 13. Contraintes légales (Bénin)

- Mentions légales : identité, RCCM / IFU, contact.
- CGV, politique de confidentialité, politique de retours.
- Bandeau cookies.
- Conservation des données de commande (anonymisation possible des comptes).
- Étiquetage cosmétiques : la cliente s'en occupe (ingrédients, péremption).
- Prix TTC par défaut ; TVA béninoise à préciser avec la cliente (questionnaire non renseigné).

## 14. Organisation, livrables et planning

Phases proposées (dates à caler avec la cliente) :
1. Validation maquettes + cahier des charges (ce document).
2. Socle : Laravel, base de données, design system.
3. Boutique cliente (catalogue, panier, checkout, suivi, comptes).
4. Administration (produits, rayons, commandes, réglages, zones, clientes, admins).
5. Paiements / WhatsApp / emails / PDF.
6. Contenus, tests, recette cliente, corrections (minimum 3 séries de modifications), formation.

Livrables : site en ligne, administration, jeu de données initial, exports CSV modèles, documentation utilisatrice courte, formation au tableau de bord, sauvegardes activées.
Recette : liste de critères d'acceptation testés un à un avec la cliente ; validation écrite avant mise en ligne.
Paiement projet : 30 % à la commande, 70 % à la livraison (Q60).
Maintenance après livraison : non incluse (Q58), à proposer en option payante.

## 15. Critères d'acceptation (extraits)

- Une visiteuse peut commander sans compte et recevoir sa référence + email.
- Une commande décrémente le stock ; une annulation le remet.
- Les frais changent selon Porto-Novo / Cotonou / autres villes.
- L'admin peut créer un produit avec photo, le masquer, et le retrouver dans la boutique.
- Le bouton WhatsApp s'ouvre avec le bon numéro et un message pré-rempli.
- Les pages légales et le bandeau cookies sont accessibles.
- Le site est utilisable sur un téléphone Android d'entrée de gamme en 3G.
- L'admin distingue clairement les nouvelles commandes des anciennes.

## 16. User stories et critères d'acceptation (V1)

| ID | En tant que | Je veux | Critère d'acceptation |
|---|---|---|---|
| US-C01 | Visiteuse | parcourir les rayons et rechercher un produit | la liste est paginée, la recherche filtre, un produit épuisé est marqué |
| US-C02 | Visiteuse | voir la fiche produit | photo, prix, stock, description et ajout au panier fonctionnent |
| US-C03 | Visiteuse | gérer mon panier | quantités limitées au stock, totaux recalculés immédiatement |
| US-C04 | Visiteuse | commander sans compte | seuls nom et téléphone sont obligatoires |
| US-C05 | Cliente | créer un compte | email unique, mot de passe >= 8 caractères |
| US-C06 | Cliente | suivre ma commande | référence + téléphone affichent le statut, sans compte |
| US-C07 | Visiteuse | retirer en magasin | la livraison passe à 0 FCFA, adresse et horaires affichés |
| US-C08 | Cliente | recevoir un email de confirmation | email reçu avec référence et récapitulatif |
| US-A01 | Admin | gérer les produits | créer, modifier, masquer, supprimer, photos multiples |
| US-A02 | Admin | gérer les rayons | créer, modifier, ordonner, masquer |
| US-A03 | Admin | gérer les zones de livraison | nom, frais, seuil de livraison offerte |
| US-A04 | Admin | traiter les commandes | filtrer, voir, changer le statut, noter, WhatsApp |
| US-A05 | Admin | annuler une commande | le stock est remis automatiquement |
| US-A06 | Admin | modifier les réglages | WhatsApp, horaires, frais, paiements, textes légaux |
| US-A07 | Propriétaire | gérer les administrateurs | inviter, attribuer un rôle, désactiver |
| US-A08 | Admin | exporter les données | CSV commandes et produits téléchargeables |

## 17. Spécifications des formulaires

**Commande (checkout)**

| Champ | Type | Obligatoire | Règles |
|---|---|---|---|
| Nom complet | texte (100) | oui | 2 à 100 caractères |
| Téléphone / WhatsApp | texte (20) | oui | 8 à 15 chiffres, préfixe +229 |
| Email | email (255) | non | format email valide |
| Mode | radio | oui | livraison ou retrait |
| Zone | select | oui si livraison | une zone active |
| Quartier / adresse / repère | texte (255) | oui si livraison | - |
| Notes livreur | texte (255) | non | - |
| Moyen de paiement | radio | oui | parmi les moyens actifs |

**Compte cliente** : nom, téléphone, email unique, mot de passe (>= 8, confirmé).

**Produit (admin)** : nom (requis, 120 max), rayon (requis), prix (entier >= 0), ancien prix (>= prix ou vide), stock (entier >= 0), unité, description (5 000 max), photos (jpg/png/webp, 2 Mo max, 5 max), visible, nouveauté, slug unique auto.

**Réglages** : nom magasin requis, WhatsApp au format international requis, horaires, zones (nom unique, frais >= 0), seuil de livraison offerte >= 0.

## 18. Cycle de vie d'une commande

États : `nouvelle`, `confirmee`, `preparation`, `pret`, `livree`, `annulee`.

| Transition | Email cliente | Effet stock |
|---|---|---|
| nouvelle -> confirmee | oui | - |
| nouvelle -> annulee | oui | remis |
| confirmee -> preparation | oui | - |
| confirmee -> annulee | oui | remis |
| preparation -> pret | oui | - |
| pret -> livree | oui | - |
| livree | - | - |
| annulee | terminal | - |

Chaque transition est journalisée (admin, date, note). Statut de paiement séparé : `en_attente`, `recu`, `echoue`, `rembourse` (V2). En V1 le paiement est marqué reçu par l'admin.

## 19. Emails et notifications

| Déclencheur | Destinataire | Sujet |
|---|---|---|
| Commande créée | Cliente | Votre commande MIXORA CMD-... est enregistrée (récap, réf., WhatsApp, suivi) |
| Commande créée | Magasin | Nouvelle commande CMD-... |
| Statut confirmée | Cliente | Votre commande est confirmée |
| Statut prêt / en livraison | Cliente | Votre commande est prête / en livraison |
| Statut livrée | Cliente | Merci pour votre achat (invitation à donner un avis en V2) |
| Annulation | Cliente | Votre commande a été annulée |
| Compte créé | Cliente | Bienvenue chez MIXORA |
| Mot de passe oublié | Cliente | Lien de réinitialisation (valable 60 minutes) |

## 20. Rôles et permissions

| Action | Propriétaire | Gestionnaire | Lecteur |
|---|---|---|---|
| Produits (CRUD) | oui | oui | - |
| Rayons (CRUD) | oui | oui | - |
| Voir commandes | oui | oui | oui |
| Changer statut commande | oui | oui | - |
| Annuler commande | oui | oui | - |
| Voir clientes | oui | oui | - |
| Exports CSV | oui | oui | - |
| Réglages | oui | - | - |
| Administrateurs | oui | - | - |

## 21. Formats d'import / export CSV

- Produits (import) : `name,category,price,old_price,stock,unit,description,visible,is_new`
- Produits (export) : `id,name,category,slug,price,old_price,stock,unit,visible,created_at`
- Commandes (export) : `référence,date,cliente,téléphone,email,mode,zone,adresse,articles,sous_total,livraison,total,paiement,statut`

## 22. Exigences non fonctionnelles détaillées

- Performance : LCP < 3 s sur 3G, page d'accueil < 1 Mo, images en chargement différé.
- Navigateurs : Chrome Android récent, Safari iOS 15+, Firefox et Edge récents.
- Accessibilité : contrastes AA, labels de formulaires, administration utilisable au clavier, cibles tactiles >= 44 px.
- Connexion lente : pas de vidéo lourde, formulaires courts, pages légères.
- Sécurité : HTTPS, rate limiting, journaux d'erreurs et d'activité admin.
- Données : consentement cookies, suppression de compte possible (anonymisation des commandes).

## 23. Plan de tests et recette

Tests automatisés (Pest / PHPUnit) au minimum :
- création de commande : stock suffisant, stock insuffisant, prix figés, référence unique ;
- annulation : stock remis ;
- frais de livraison par zone et livraison offerte au seuil ;
- droits des rôles admin.

Recette manuelle (checklist avec la cliente) :
- parcours invité complet, puis parcours avec compte ;
- modification du panier, produit masqué, produit épuisé ;
- livraison vs retrait, suivi, email reçu, WhatsApp correct ;
- admin : statut de commande, photo produit, export CSV ;
- affichage mobile et connexion lente.

## 24. Risques et parades

| Risque | Impact | Parade |
|---|---|---|
| Contenus indisponibles (photos, textes) | retard de mise en ligne | placeholders, demande des contenus dès le départ |
| PayPal impossible au Bénin | option à retirer | vérifier avant développement |
| Agrégateur mobile money indisponible | paiement auto retardé | paiement manuel + WhatsApp en V1 |
| Hébergement mutualisé limité | lenteur | cache, images compressées, pagination |
| Cliente peu autonome | dépendance au prestataire | formation, document court, réglages simples |
| Dépassement de périmètre | coût | V2 ou avenant signé |

## 25. Estimation d'effort indicative (à affiner)

| Lot | Effort |
|---|---|
| Socle + design system | 3-4 j |
| Boutique cliente | 8-10 j |
| Administration | 6-8 j |
| Paiements / WhatsApp / emails / PDF | 3-4 j |
| Contenus, tests, recette, corrections | 5-7 j |
| Formation + mise en ligne | 1-2 j |
| Total indicatif V1 | ~26-35 jours de développement |

Hors V2. À recaler selon le budget et la date de mise en ligne.

## 26. Points à trancher avec la cliente avant démarrage

1. PayPal : peut-elle vraiment recevoir des paiements au Bénin ?
2. Qui met à jour produits et prix (Q17 « la cliente » vs Q46 « le prestataire ») ?
3. Administrateurs : combien, qui, quels droits (Q50/Q51) ?
4. Logo, photos et descriptions produits (Q8/Q9) : qui fournit, quand ?
5. Budget et date cible (Q54/Q55).
6. RCCM/IFU (Q29) et TVA (Q30) pour les mentions légales.
7. Nom de domaine : .bj ou .com (Q43).
8. Textes et photos (Q56) : qui fournit et à quelle date ?

---

Fin du document. Toute demande hors de ce périmètre part en V2 ou fait l'objet d'un avenant.
