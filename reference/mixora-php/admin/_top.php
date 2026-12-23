<?php require_once __DIR__ . '/../includes/functions.php'; admin_required(); $titre = $titre ?? 'Administration'; ?>
<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?> – Administration MIXORA</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Hanken+Grotesk:wght@400;500;700&display=swap">
<link rel="stylesheet" href="<?= BASE ?>/assets/style.css"></head><body>
<div class="adm-bar"><div class="wrap"><b>MIXORA</b>
<a href="index.php">Tableau de bord</a><a href="commandes.php">Commandes</a><a href="produits.php">Produits</a><a href="parametres.php">Réglages</a>
<a href="<?= BASE ?>/" target="_blank">Voir le site</a><a href="logout.php" style="margin-left:auto">Déconnexion</a></div></div>
<main class="wrap page-main">
<?php if ($f = flash()) echo '<p class="alert">' . e($f) . '</p>'; ?>
