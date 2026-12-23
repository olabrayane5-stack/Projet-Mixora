<?php $titre = 'Mille envies, une seule adresse'; require 'includes/header.php';
$cats = db()->query('SELECT * FROM categories ORDER BY id')->fetchAll(); ?>
<main>
<div class="wrap hero"><h1>Mille envies, une seule adresse.</h1>
<p>Beauté, maison, cuisine, électro, enfants et mode : tout MIXORA, en magasin à Porto-Novo et en ligne, livré chez vous ou à retirer sur place.</p>
<div class="row"><a class="btn" href="boutique.php">Voir la boutique</a><a class="btn alt" href="#magasin">Venir au magasin</a></div></div>
<div class="wrap"><div class="rayons"><?php foreach ($cats as $c): ?>
<a class="rayon" href="boutique.php?rayon=<?= (int)$c['id'] ?>"><h3>MIXORA <?= e($c['nom']) ?></h3><span><?= e($c['description']) ?></span></a><?php endforeach; ?></div></div>
<section class="s"><div class="wrap"><h2>Nouveautés</h2><p class="sub">Les derniers produits arrivés.</p>
<div class="grid"><?php foreach (produits('1', [], 8) as $p) echo card($p); ?></div></div></section>
<section class="s band" id="livraison"><div class="wrap"><h2>Payer et recevoir, simplement</h2>
<div class="cols"><div><h3>Paiement</h3><ul><?php foreach (PAIEMENTS as $m) echo '<li>' . e($m) . '</li>'; ?></ul></div>
<div><h3>Livraison</h3><ul><?php foreach (db()->query('SELECT * FROM zones ORDER BY id') as $z) echo '<li>' . e($z['nom']) . ' : ' . fcfa($z['frais']) . '</li>'; ?></ul>
<?php if ((int)param('seuil_gratuit', 0) > 0) echo '<p>Livraison offerte dès ' . fcfa(param('seuil_gratuit')) . '.</p>'; ?></div>
<div><h3>Retrait en magasin</h3><ul><li>Commandez en ligne, passez récupérer</li><li><?= e(param('horaires')) ?></li></ul></div></div></div></section>
<section class="s" id="magasin"><div class="wrap"><h2>Le magasin</h2><div class="cols" style="margin-top:20px">
<div><h3>Adresse</h3><p><?= e(param('adresse')) ?></p><a class="btn alt" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode(param('adresse')) ?>">Itinéraire Google Maps</a></div>
<div><h3>Horaires</h3><p><?= e(param('horaires')) ?></p></div>
<div><h3>Contact</h3><p><a target="_blank" rel="noopener" href="<?= e(wa()) ?>">WhatsApp</a></p></div></div></div></section>
</main>
<?php require 'includes/footer.php'; ?>
