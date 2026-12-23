<?php $titre = 'Boutique'; require 'includes/header.php';
$cats = db()->query('SELECT * FROM categories ORDER BY id')->fetchAll();
$r = (int)($_GET['rayon'] ?? 0); $q = trim($_GET['q'] ?? '');
$w = '1'; $a = [];
if ($r) { $w .= ' AND p.categorie_id = ?'; $a[] = $r; }
if ($q !== '') { $w .= ' AND p.nom LIKE ?'; $a[] = '%' . $q . '%'; }
$liste = produits($w, $a); ?>
<main class="wrap page-main"><h1>La boutique</h1>
<form class="filters" method="get"><a class="chip<?= $r ? '' : ' on' ?>" href="boutique.php">Tous</a>
<?php foreach ($cats as $c) echo '<a class="chip' . ($r == $c['id'] ? ' on' : '') . '" href="boutique.php?rayon=' . (int)$c['id'] . '">' . e($c['nom']) . '</a>'; ?>
<input type="search" name="q" placeholder="Rechercher un produit" value="<?= e($q) ?>"><?php if ($r) echo '<input type="hidden" name="rayon" value="' . $r . '">'; ?></form>
<div class="grid"><?php foreach ($liste as $p) echo card($p); if (!$liste) echo '<p>Aucun produit trouvé.</p>'; ?></div></main>
<?php require 'includes/footer.php'; ?>
