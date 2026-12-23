<?php require_once __DIR__ . '/functions.php'; $titre = $titre ?? 'MIXORA'; ?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?> – MIXORA</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Hanken+Grotesk:wght@400;500;700&display=swap">
<link rel="stylesheet" href="<?= BASE ?>/assets/style.css"></head><body>
<header class="site-header"><div class="wrap">
  <a class="logo" href="<?= BASE ?>/">MIXORA<i>.</i></a>
  <nav><a href="<?= BASE ?>/boutique.php">Boutique</a><a href="<?= BASE ?>/#livraison">Livraison</a><a href="<?= BASE ?>/#magasin">Magasin</a><a href="<?= BASE ?>/suivi.php">Suivre ma commande</a>
  <a class="btn alt" href="<?= BASE ?>/panier.php">Panier (<?= cart_count() ?>)</a></nav>
</div></header>
<?php if ($f = flash()): ?><div class="wrap"><p class="alert"><?= e($f) ?></p></div><?php endif; ?>
