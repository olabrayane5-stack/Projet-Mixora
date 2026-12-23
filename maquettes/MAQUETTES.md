# MIXORA - Maquettes Balsamiq (mobile d'abord)

Ce dossier contient la maquette complète du projet en basse fidélité :

- `wireframes-client-mobile.html` : 12 écrans cliente + composants globaux
- `wireframes-admin-mobile.html` : 9 écrans admin mobile + 2 écrans bureau

Ouvrir les fichiers HTML dans un navigateur pour les voir. Chaque écran est prêt à être
redessiné dans Balsamiq avec les widgets indiqués.

## Comment reproduire dans Balsamiq

1. Nouveau projet "MIXORA", contrôles : `Phone Frame` en 360x640 (mobile) et `Browser Window` 1024 (bureau).
2. Ajouter les libellés, puis les widgets dans cet ordre de priorité :
   P0 = indispensable pour la démo cliente, P1 = important, P2 = plus tard.
3. Garder la basse fidélité : pas de vraies photos (Image Placeholder), pas de couleurs.
   Les couleurs de la marque (vert émeraude, doré, blanc) viennent seulement à la maquette finale.

## Partie cliente (mobile) - ordre de travail conseillé

| # | Écran | Priorité | Widgets Balsamiq principaux |
|---|-------|----------|----------------------------|
| 01 | Accueil | P0 | Phone Frame, Header Bar, Search Field, Image Placeholder, 6 Button (rayons), 2 Product Card, Floating Button WhatsApp, Bottom Nav |
| 02 | Boutique / rayon + recherche | P0 | Header Bar, Search Field, 2 Combo Box, Tabs, 4 Product Card (un "Épuisé") |
| 03 | Fiche produit | P0 | Header Bar, Image Placeholder large, Text, 2 Combo Box variantes, Input quantité, 2 Button, Text Area, produits liés |
| 04 | Panier | P0 | Header Bar, 2 Item Card (+/-), Input promo, Lines totaux, 2 Button |
| 05 | Commande - étape 1 | P0 | Header Bar, Stepper 3 étapes, 5 Input Fields, Tabs Livraison/Retrait, Combo Box zone, Button |
| 06 | Commande - étape 2 | P0 | Stepper, 5 Radio Buttons, Info Box, Lines récap, Button |
| 07 | Confirmation | P0 | Header Bar, Icon succès, Info Box référence, Lines, 3 Button (dont WhatsApp) |
| 08 | Suivi commande | P1 | Header Bar, 2 Input Fields, Button, Timeline statuts, Button WhatsApp |
| 09 | Compte cliente | P1 | Header Bar, Tabs, 2 Input Fields, Button, Link, Button secondaire |
| 10 | Mon compte | P1 | Header Bar, Menu List Items, Order Card + Badge, Button |
| 11 | Contact / magasin | P1 | Header Bar, Map Placeholder, List Items, 3 Button, Row réseaux |
| 12 | Pages légales | P2 | Header Bar, Tabs, Text Area, Cookie Banner |
| G1 | Menu drawer | P1 | Header Bar, List Items, Button WhatsApp |
| G2 | États vides / erreurs | P1 | Message Box (panier vide, aucun résultat, erreur, succès) |

## Administration - ordre de travail conseillé

| # | Écran | Priorité | Widgets Balsamiq principaux |
|---|-------|----------|----------------------------|
| A1 | Connexion admin | P0 | Text logo, 2 Input Fields, Button |
| A2 | Tableau de bord | P0 | Header Bar, 4 KPI Card, 2 Order Card + Badge, Button, Alert List, Bottom Nav |
| A3 | Commandes | P0 | Header Bar, Search Field, Tabs statuts, 3 Order Card |
| A4 | Détail commande | P0 | Header Bar, Badge, Client Card, Lines articles, Combo Box statut, Text Area note, 3 Button |
| A5 | Produits | P0 | Header Bar, Search Field, 2 Combo Box, Product Card, Button Ajouter |
| A6 | Édition produit | P0 | Header Bar, Image Upload, 5 Input Fields, 2 Toggle Switch, 2 Button |
| A7 | Rayons | P1 | Header Bar, List Items, Button |
| A8 | Réglages | P0 | Header Bar, groupes d'Input Fields, Toggle Switch, Button |
| A9 | Clientes | P2 | Header Bar, Search Field, List Items |
| D1 | Commandes (bureau) | P1 | Browser Window, Sidebar, Data Grid, Search, Combo, Button |
| D2 | Produits (bureau) | P1 | Browser Window, Sidebar, Data Grid, Button, Pagination |

## Statuts de commande (à reprendre partout)

Nouvelle -> Confirmée -> En préparation -> Prête / en livraison -> Livrée / retirée
(Annulée = remet les produits en stock)

## Notes issues du questionnaire cliente

- Mobile d'abord (Q41), français (Q34).
- Paiement : MTN MoMo, Celtis Money, PayPal (Q20) ; retrait magasin ET livraison (Q26).
- Livraison : Porto-Novo, Cotonou, autres villes du Bénin (Q21).
- Transport : "novi voyage" + livreur propre ; le magasin prépare les colis (Q22-Q23).
- Horaires affichés : 08h - 21h (Q28).
- Comptes clientes + bouton WhatsApp (Q25).
- Intégrations : WhatsApp, Instagram, Facebook, TikTok, Google Maps (Q48).
- Variantes produit : plus tard (Q16) - prévoir l'emplacement dans la fiche produit.
- Rayons : BEAUTÉ, MAISON, CUISINE, ÉLECTRO, KIDS, MODE (Q6).

## A valider avec la cliente avant de dessiner en détail

- Logo et photos produits (Q8-Q9 non renseignés)
- Nombre de produits par rayon (Q13)
- Budget, date de mise en ligne, textes/photos (Q54-Q56)
- Administrateurs du tableau de bord (Q50-Q51)
