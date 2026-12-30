# MIXORA - Guide d'utilisation de l'administration

Pour la cliente : tout ce dont vous avez besoin au quotidien, sans jargon.
Adresse de l'administration : `http://localhost/Projet_Mixora/boutique/public/bureau-mixora-7k9x` (en ligne : `https://votredomaine/bureau-mixora-7k9x`). Gardez cette adresse pour vous : ajoutez-la à vos favoris, ne la partagez pas publiquement.

## 1. Se connecter

- Ouvrez l'adresse ci-dessus (votre favori) et saisissez votre email + mot de passe.
- Après 5 mauvais mots de passe, la connexion est bloquée 1 minute.
- Pour changer votre mot de passe : cliquez sur votre nom en bas du menu de gauche → « Changer mon mot de passe ».

## 2. Tableau de bord

Vous y voyez en un coup d'œil : nouvelles commandes, ventes du jour et du mois, panier moyen, produits en ligne,
stock faible et ruptures, dernières commandes et produits les plus vendus. Cliquez sur une commande pour l'ouvrir.

## 3. Produits (menu « Produits »)

- **Ajouter** : bouton « Nouveau produit ». Renseignez le nom, le rayon, le prix, le stock, l'unité et une description.
  Ajoutez jusqu'à 5 photos (JPG, PNG ou WebP, 2 Mo max chacune) : elles sont automatiquement optimisées.
- **Ancien prix** : pour afficher un prix barré (promotion), mettez un ancien prix supérieur au prix actuel.
- **Slug** : l'adresse de la fiche produit. Laissez vide : il est généré à partir du nom.
- **Stock à 0 = rupture** : un produit dont le stock tombe à 0 disparaît automatiquement de la boutique (il reste dans l'administration avec le badge « Rupture »). Il réapparaît tout seul dès que vous saisissez un nouveau stock. Une cliente qui l'avait déjà mis dans son panier le voit marqué « Plus disponible — à retirer » (non compté dans le total).
- **Visible / Nouveauté** : décochez « Visible » pour retirer un produit de la boutique sans le supprimer.
- **Modifier / Masquer / Dupliquer / Supprimer** : depuis la liste. Un produit déjà commandé ne peut pas être supprimé
  (masquez-le) pour garder l'historique des ventes.
- **Import / export CSV** : « Export CSV » télécharge tout le catalogue ; « Modèle CSV » donne le fichier à remplir
  pour importer plusieurs produits d'un coup (les produits dont le slug existe déjà sont ignorés).
- **Mettre à jour prix et stocks en masse (sans développeur)** : exportez le catalogue, modifiez les prix et
  stocks dans un tableur (Excel ou LibreOffice), réimportez le fichier en cochant
  « Mettre à jour les produits existants » : prix, ancien prix, stock, descriptions et visibilité sont remplacés
  pour les produits qui portent le même nom. Sans la case, les produits existants sont ignorés (aucun doublon).
- **Photos en masse** : téléchargez les photos depuis Internet, renommez chaque fichier avec le nom du produit
  (par exemple `savon-dove-barre-de-savon-creme-90-g.jpg`), sélectionnez-les toutes dans « Importer des photos
  en masse » en bas de la page Produits : chacune sera rattachée automatiquement au produit qui porte ce nom,
  et les visuels provisoires sont remplacés. Les fichiers sans produit correspondant sont signalés.

## 4. Rayons

Les univers de la boutique (Beauté, Maison, Cuisine, Électro, Kids, Mode). Vous pouvez créer, renommer,
réordonner, masquer un rayon ou changer son image. Un rayon qui contient des produits ne peut pas être supprimé.

## 5. Commandes (menu « Commandes »)

- **Liste** : filtrez par statut, par période ou cherchez une référence, un nom ou un téléphone.
- **Ouvrir une commande** : articles, cliente, adresse, notes de la cliente, paiement, historique.
- **Changer le statut** : Nouvelle → Confirmée → En préparation → Prête/en livraison → Livrée. La cliente reçoit
  un email si elle en a laissé un.
- **Paiement d'abord** : marquez « Reçu » dès que l'argent est arrivé sur le numéro de la boutique
  (MtN MoMo, Celtis…) ou sur WhatsApp, ou « Échoué ». Le système bloque la préparation et la livraison
  tant que le paiement d'une commande à distance n'est pas « Reçu ». Exceptions : espèces à la livraison
  et paiement au retrait se règlent à la remise du colis — la commande peut alors avancer jusqu'à
  « Prête » / « En livraison », mais elle ne passe à « Livrée » qu'une fois le paiement marqué « Reçu ».
- **Note interne** : visible uniquement par l'équipe.
- **WhatsApp à la cliente** : ouvre WhatsApp avec un message prêt.
- **Imprimer le reçu (PDF)** : reçu de la commande.
- **Annuler** : uniquement avant la livraison ; le stock des articles est remis automatiquement.

## 6. Zones de livraison

Ajoutez ou modifiez les villes desservies et les frais (Porto-Novo, Cotonou, autres villes…).
Une zone peut être désactivée sans être supprimée. La livraison offerte au seuil (réglage du magasin) s'applique à toutes les zones.

## 7. Réglages du magasin (propriétaire uniquement)

Nom, slogan, email, téléphone, WhatsApp, adresse, horaires, seuil de livraison offerte, seuil de stock faible,
boutique ouverte ou fermée, moyens de paiement acceptés, réseaux sociaux.
Quand la boutique est « fermée », les clientes peuvent regarder mais pas commander.

## 8. Clientes et Administrateurs

- **Clientes** : les personnes qui ont créé un compte. Vous voyez leurs commandes et le total dépensé.
- **Administrateurs** (propriétaire uniquement) : invitez un compte (gestionnaire ou lecteur), changez son rôle
  ou désactivez-le. Un propriétaire ne peut pas se retirer lui-même ses droits.

## 9. Sauvegardes

Le prestataire met en place une sauvegarde automatique de la base et des images (cron quotidien).
Ne supprimez pas le dossier des sauvegardes de l'hébergement.

## 10. En cas de problème

- Une erreur à l'écran : notez la page et ce qui était fait, prévenez le prestataire.
- Un produit disparu : vérifiez son stock dans Produits (à 0, il est en rupture et masqué de la boutique jusqu'à son réapprovisionnement) et son statut « Visible ».
- Une commande introuvable : cherchez par téléphone ou par référence dans Commandes.
- Mot de passe perdu : le propriétaire peut réinitialiser le mot de passe d'un autre compte admin, ou vous pouvez demander une réinitialisation depuis la page connexion (site cliente).
