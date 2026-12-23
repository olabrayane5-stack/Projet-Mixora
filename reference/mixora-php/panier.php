<?php require 'includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check(); $id = (int)($_POST['id'] ?? 0); $a = $_POST['action'] ?? '';
  if ($a === 'add') { $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + max(1, (int)($_POST['qte'] ?? 1)); flash('Produit ajouté au panier.'); }
  if ($a === 'set') { $q = (int)($_POST['qte'] ?? 0); if ($q > 0) $_SESSION['cart'][$id] = $q; else unset($_SESSION['cart'][$id]); }
  if ($a === 'del') unset($_SESSION['cart'][$id]);
  go('panier.php');
}
$titre = 'Panier'; require 'includes/header.php';
$lignes = []; $total = 0;
foreach (cart() as $id => $q) {
  $r = produits('p.id = ?', [$id], 1);
  if (!$r) { unset($_SESSION['cart'][$id]); continue; }
  $p = $r[0]; $q = min($q, max(1, (int)$p['stock'])); $_SESSION['cart'][$id] = $q;
  $lignes[] = [$p, $q]; $total += $p['prix'] * $q;
} ?>
<main class="wrap page-main"><h1>Votre panier</h1>
<?php if (!$lignes): ?><p>Votre panier est vide. <a href="boutique.php">Voir la boutique</a></p><?php else: ?>
<table class="tbl"><thead><tr><th>Produit</th><th>Prix</th><th>Quantité</th><th>Total</th><th></th></tr></thead><tbody>
<?php foreach ($lignes as [$p, $q]): ?><tr><td><?= e($p['nom']) ?></td><td><?= fcfa($p['prix']) ?></td>
<td><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="set"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="number" name="qte" value="<?= $q ?>" min="0" max="<?= (int)$p['stock'] ?>" style="width:70px"><button class="btn alt">OK</button></form></td>
<td><?= fcfa($p['prix'] * $q) ?></td>
<td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="del"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn alt">Retirer</button></form></td></tr><?php endforeach; ?></tbody></table>
<p class="big">Sous-total : <strong><?= fcfa($total) ?></strong></p><p><a class="btn" href="commande.php">Passer la commande</a></p><?php endif; ?></main>
<?php require 'includes/footer.php'; ?>
