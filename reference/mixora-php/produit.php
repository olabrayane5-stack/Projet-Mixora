<?php require 'includes/functions.php';
$l = produits('p.id = ?', [(int)($_GET['id'] ?? 0)], 1);
if (!$l) { http_response_code(404); $titre = 'Introuvable'; require 'includes/header.php'; echo '<main class="wrap page-main"><h1>Produit introuvable</h1><a href="boutique.php">Retour à la boutique</a></main>'; require 'includes/footer.php'; exit; }
$p = $l[0]; $titre = $p['nom']; require 'includes/header.php'; ?>
<main class="wrap page-main"><div class="detail"><div class="dimg"><?= img($p) ?></div><div>
<small>MIXORA <?= e($p['cat']) ?></small><h1><?= e($p['nom']) ?></h1><p class="price big"><?= fcfa($p['prix']) ?></p>
<p><?= nl2br(e($p['description'])) ?></p>
<?php if ($p['stock'] > 0): ?><form method="post" action="panier.php" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
<input type="number" name="qte" value="1" min="1" max="<?= (int)$p['stock'] ?>" aria-label="Quantité" style="width:80px"><button class="btn">Ajouter au panier</button></form>
<p><a class="btn wa-btn" target="_blank" rel="noopener" href="<?= e(wa('Bonjour MIXORA, je souhaite commander : ' . $p['nom'])) ?>">Commander sur WhatsApp</a></p>
<?php else: ?><p><strong>Produit épuisé.</strong></p><?php endif; ?></div></div></main>
<?php require 'includes/footer.php'; ?>
