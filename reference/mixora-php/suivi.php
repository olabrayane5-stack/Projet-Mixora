<?php $titre = 'Suivre ma commande'; require 'includes/header.php'; $c = null; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check(); $s = db()->prepare('SELECT * FROM commandes WHERE reference = ? AND telephone = ?'); $s->execute([trim($_POST['ref'] ?? ''), trim($_POST['tel'] ?? '')]); $c = $s->fetch();
  if (!$c) $err = 'Aucune commande ne correspond à cette référence et ce téléphone.';
} ?>
<main class="wrap page-main"><h1>Suivre ma commande</h1>
<form method="post" class="form"><?= csrf_field() ?><label>Référence (ex : MX261219-AB12)<input name="ref" required></label><label>Téléphone utilisé pour la commande<input name="tel" required></label><button class="btn">Voir l’état</button></form>
<?php if ($err) echo '<p class="alert err">' . e($err) . '</p>'; if ($c) echo '<p class="alert">Commande <strong>' . e($c['reference']) . '</strong> : <strong>' . e(STATUTS[$c['statut']]) . '</strong> (' . fcfa($c['total']) . ').</p>'; ?></main>
<?php require 'includes/footer.php'; ?>
