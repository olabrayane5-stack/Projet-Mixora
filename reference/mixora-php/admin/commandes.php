<?php $titre = 'Commandes'; require '_top.php';
$st = $_GET['statut'] ?? ''; $q = trim($_GET['q'] ?? ''); $sql = 'SELECT * FROM commandes WHERE 1'; $a = [];
if (isset(STATUTS[$st])) { $sql .= ' AND statut = ?'; $a[] = $st; }
if ($q !== '') { $sql .= ' AND (reference LIKE ? OR client_nom LIKE ? OR telephone LIKE ?)'; $l = '%' . $q . '%'; array_push($a, $l, $l, $l); }
$s = db()->prepare($sql . ' ORDER BY id DESC LIMIT 200'); $s->execute($a); $liste = $s->fetchAll(); ?>
<h1>Commandes</h1>
<form method="get" class="filters"><a class="chip<?= $st ? '' : ' on' ?>" href="commandes.php">Toutes</a>
<?php foreach (STATUTS as $k => $v) echo '<a class="chip' . ($st === $k ? ' on' : '') . '" href="commandes.php?statut=' . $k . '">' . e($v) . '</a>'; ?>
<input type="search" name="q" placeholder="Référence, nom ou téléphone" value="<?= e($q) ?>" style="max-width:260px"><?php if ($st) echo '<input type="hidden" name="statut" value="' . e($st) . '">'; ?></form>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Référence</th><th>Client</th><th>Téléphone</th><th>Réception</th><th>Paiement</th><th>Total</th><th>Statut</th><th>Date</th></tr></thead><tbody>
<?php foreach ($liste as $c): ?><tr><td><a href="commande.php?id=<?= (int)$c['id'] ?>"><?= e($c['reference']) ?></a></td><td><?= e($c['client_nom']) ?></td><td><?= e($c['telephone']) ?></td>
<td><?= $c['mode'] === 'retrait' ? 'Retrait' : e($c['zone']) ?></td><td><?= e($c['paiement']) ?></td><td><?= fcfa($c['total']) ?></td>
<td><span class="badge <?= e($c['statut']) ?>"><?= e(STATUTS[$c['statut']]) ?></span></td><td><?= e($c['created_at']) ?></td></tr><?php endforeach; if (!$liste) echo '<tr><td colspan="8">Aucune commande.</td></tr>'; ?></tbody></table></div>
<?php require '_bottom.php'; ?>
