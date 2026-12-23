<?php require_once __DIR__ . '/../includes/functions.php'; admin_required();
$pdo = db(); $id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT * FROM commandes WHERE id = ?'); $s->execute([$id]); $c = $s->fetch();
if (!$c) { flash('Commande introuvable.'); go('commandes.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check(); $new = $_POST['statut'] ?? $c['statut'];
  if (isset(STATUTS[$new]) && $c['statut'] !== 'annulee') {
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE commandes SET statut = ?, note = ? WHERE id = ?')->execute([$new, trim($_POST['note'] ?? ''), $id]);
    if ($new === 'annulee') $pdo->prepare('UPDATE produits p JOIN commande_lignes l ON l.produit_id = p.id SET p.stock = p.stock + l.quantite WHERE l.commande_id = ?')->execute([$id]);
    $pdo->commit(); flash('Commande mise à jour.');
  } else flash('Une commande annulée ne peut plus être modifiée.');
  go('commande.php?id=' . $id);
}
$titre = 'Commande ' . $c['reference']; require '_top.php';
$l = $pdo->prepare('SELECT * FROM commande_lignes WHERE commande_id = ?'); $l->execute([$id]); $lignes = $l->fetchAll();
$msg = 'Bonjour ' . $c['client_nom'] . ', votre commande MIXORA ' . $c['reference'] . ' est : ' . STATUTS[$c['statut']] . '.';
$tel = preg_replace('/\D/', '', $c['telephone']); ?>
<h1>Commande <?= e($c['reference']) ?></h1>
<p><span class="badge <?= e($c['statut']) ?>"><?= e(STATUTS[$c['statut']]) ?></span> reçue le <?= e($c['created_at']) ?></p>
<div class="cols"><div><h3>Client</h3><p><?= e($c['client_nom']) ?><br><?= e($c['telephone']) ?><br><?= e($c['email']) ?></p>
<p class="no-print"><a class="btn wa-btn" target="_blank" rel="noopener" href="https://wa.me/<?= e($tel) ?>?text=<?= rawurlencode($msg) ?>">Écrire sur WhatsApp</a></p></div>
<div><h3>Réception et paiement</h3><p><?= $c['mode'] === 'retrait' ? 'Retrait en magasin' : 'Livraison : ' . e($c['zone']) . '<br>' . nl2br(e($c['adresse'])) ?><br>Paiement : <?= e($c['paiement']) ?></p></div></div>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Produit</th><th>Prix</th><th>Qté</th><th>Total</th></tr></thead><tbody>
<?php foreach ($lignes as $r) echo '<tr><td>' . e($r['nom']) . '</td><td>' . fcfa($r['prix']) . '</td><td>' . (int)$r['quantite'] . '</td><td>' . fcfa($r['prix'] * $r['quantite']) . '</td></tr>'; ?>
<tr><td colspan="3">Livraison</td><td><?= fcfa($c['frais']) ?></td></tr><tr><td colspan="3"><strong>Total</strong></td><td><strong><?= fcfa($c['total']) ?></strong></td></tr></tbody></table></div>
<?php if ($c['statut'] !== 'annulee'): ?><form method="post" class="form no-print"><?= csrf_field() ?>
<label>Changer le statut<select name="statut"><?php foreach (STATUTS as $k => $v) echo '<option value="' . $k . '"' . ($k === $c['statut'] ? ' selected' : '') . '>' . e($v) . '</option>'; ?></select></label>
<label>Note interne<textarea name="note" rows="3"><?= e($c['note']) ?></textarea></label>
<button class="btn">Enregistrer</button><p class="note">Annuler une commande remet les produits en stock. Une commande annulée est définitive.</p></form>
<?php else: ?><p class="note">Commande annulée, les produits ont été remis en stock.</p><?php endif; ?>
<p class="no-print"><button class="btn alt" onclick="window.print()">Imprimer</button> <a class="btn alt" href="commandes.php">Retour à la liste</a></p>
<?php require '_bottom.php'; ?>
