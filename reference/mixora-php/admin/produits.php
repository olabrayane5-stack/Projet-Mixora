<?php require_once __DIR__ . '/../includes/functions.php'; admin_required();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check(); $id = (int)($_POST['id'] ?? 0);
  if (($_POST['action'] ?? '') === 'toggle') { db()->prepare('UPDATE produits SET actif = 1 - actif WHERE id = ?')->execute([$id]); }
  if (($_POST['action'] ?? '') === 'del') {
    $s = db()->prepare('SELECT image FROM produits WHERE id = ?'); $s->execute([$id]); $im = $s->fetchColumn();
    db()->prepare('DELETE FROM produits WHERE id = ?')->execute([$id]);
    if ($im && is_file(ROOT . '/uploads/' . $im)) unlink(ROOT . '/uploads/' . $im);
    flash('Produit supprimé.');
  }
  go('produits.php');
}
$titre = 'Produits'; require '_top.php';
$liste = db()->query('SELECT p.*, c.nom AS cat FROM produits p JOIN categories c ON c.id = p.categorie_id ORDER BY p.id DESC')->fetchAll(); ?>
<h1>Produits</h1><p><a class="btn" href="produit.php">Ajouter un produit</a></p>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Produit</th><th>Rayon</th><th>Prix</th><th>Stock</th><th>Visible</th><th></th></tr></thead><tbody>
<?php foreach ($liste as $p): ?><tr><td><a href="produit.php?id=<?= (int)$p['id'] ?>"><?= e($p['nom']) ?></a></td><td><?= e($p['cat']) ?></td><td><?= fcfa($p['prix']) ?></td><td><?= (int)$p['stock'] ?></td>
<td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn alt"><?= $p['actif'] ? 'Oui' : 'Non' ?></button></form></td>
<td><form method="post" onsubmit="return confirm('Supprimer ce produit ?')"><?= csrf_field() ?><input type="hidden" name="action" value="del"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn alt">Supprimer</button></form></td></tr><?php endforeach; ?></tbody></table></div>
<?php require '_bottom.php'; ?>
