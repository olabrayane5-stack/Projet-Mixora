<?php $titre = 'Tableau de bord'; require '_top.php';
$n = array_fill_keys(array_keys(STATUTS), 0);
foreach (db()->query('SELECT statut, COUNT(*) c FROM commandes GROUP BY statut') as $r) $n[$r['statut']] = $r['c'];
$jour = db()->query('SELECT COUNT(*) c, COALESCE(SUM(total),0) t FROM commandes WHERE DATE(created_at) = CURDATE() AND statut <> "annulee"')->fetch();
$bas = db()->query('SELECT id, nom, stock FROM produits WHERE actif = 1 AND stock <= 3 ORDER BY stock LIMIT 10')->fetchAll();
$rec = db()->query('SELECT * FROM commandes ORDER BY id DESC LIMIT 8')->fetchAll(); ?>
<h1>Tableau de bord</h1>
<div class="stats"><div class="stat"><b><?= (int)$n['nouvelle'] ?></b>Nouvelles commandes</div><div class="stat"><b><?= (int)($n['confirmee'] + $n['preparation'] + $n['pret']) ?></b>En cours</div>
<div class="stat"><b><?= (int)$jour['c'] ?></b>Commandes aujourd’hui</div><div class="stat"><b><?= fcfa($jour['t']) ?></b>Ventes aujourd’hui</div></div>
<h2>Dernières commandes</h2>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Référence</th><th>Client</th><th>Total</th><th>Statut</th><th>Date</th></tr></thead><tbody>
<?php foreach ($rec as $c): ?><tr><td><a href="commande.php?id=<?= (int)$c['id'] ?>"><?= e($c['reference']) ?></a></td><td><?= e($c['client_nom']) ?></td><td><?= fcfa($c['total']) ?></td><td><span class="badge <?= e($c['statut']) ?>"><?= e(STATUTS[$c['statut']]) ?></span></td><td><?= e($c['created_at']) ?></td></tr><?php endforeach; if (!$rec) echo '<tr><td colspan="5">Aucune commande pour le moment.</td></tr>'; ?></tbody></table></div>
<?php if ($bas): ?><h2>Stock faible</h2><ul><?php foreach ($bas as $p) echo '<li><a href="produit.php?id=' . (int)$p['id'] . '">' . e($p['nom']) . '</a> : ' . (int)$p['stock'] . ' en stock</li>'; ?></ul><?php endif; ?>
<?php require '_bottom.php'; ?>
