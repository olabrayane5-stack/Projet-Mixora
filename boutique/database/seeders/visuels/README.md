# Visuels de démonstration (J16/J18)

Visuels d'illustration des 14 produits de démonstration du catalogue, en attendant
les vraies photos de la cliente (recette J17).

- Un fichier WebP 1200×900 par produit, nommé comme le slug du produit.
- Dessinés par `generer_visuels_demo.php` (GD, palette de la charte, mention
  « Visuel de démonstration — à remplacer par la photo réelle »).
- `ProductSeeder` les copie dans `storage/app/public/products/demo-{slug}.webp`
  et les rattache au produit (un seul visuel par produit, rejouable sans doublon).
- Pour les retirer d'un produit : les remplacer dans l'admin par les vraies photos
  (nouvelle image à trier avant, puis supprimer le visuel « demo-… »).
- Régénérer les visuels : `C:\xampp\php\php.exe database\seeders\visuels\generer_visuels_demo.php`.
- Bannière d'accueil : `generer_banniere_demo.php` compose `public/images/accueil-banniere.webp` (1600×900) à partir de quatre visuels de démonstration sur fond émeraude/or ; à remplacer par la photo réelle de la boutique.
  `C:\xampp\php\php.exe database/seeders/visuels/generer_banniere_demo.php`.
