<?php $titre = 'Commande envoyée'; require 'includes/header.php';
$s = db()->prepare('SELECT * FROM commandes WHERE reference = ?'); $s->execute([$_GET['ref'] ?? '']); $c = $s->fetch();
if (!$c || ($_SESSION['derniere'] ?? '') !== $c['reference']) { echo '<main class="wrap page-main"><p>Commande introuvable. Utilisez « Suivre ma commande ».</p></main>'; require 'includes/footer.php'; exit; }
$l = db()->prepare('SELECT * FROM commande_lignes WHERE commande_id = ?'); $l->execute([$c['id']]); $lignes = $l->fetchAll();
$msg = "Bonjour MIXORA, ma commande " . $c['reference'] . " (" . fcfa($c['total']) . ", paiement " . $c['paiement'] . ").";  ?>
<main class="wrap page-main"><h1>Merci, votre commande est envoyée</h1>
<p>Référence : <strong><?= e($c['reference']) ?></strong> (gardez-la pour suivre votre commande).</p>
<table class="tbl"><tbody><?php foreach ($lignes as $r) echo '<tr><td>' . e($r['nom']) . ' × ' . (int)$r['quantite'] . '</td><td>' . fcfa($r['prix'] * $r['quantite']) . '</td></tr>'; ?>
<tr><td>Livraison</td><td><?= fcfa($c['frais']) ?></td></tr><tr><td><strong>Total</strong></td><td><strong><?= fcfa($c['total']) ?></strong></td></tr></tbody></table>
<p>Paiement choisi : <?= e($c['paiement']) ?>. Le magasin vous contacte pour finaliser.</p>
<p><a class="btn wa-btn" target="_blank" rel="noopener" href="<?= e(wa($msg)) ?>">Prévenir le magasin sur WhatsApp</a> <a class="btn alt" href="boutique.php">Continuer mes achats</a></p></main>
<?php require 'includes/footer.php'; ?>
