<?php require_once __DIR__ . '/../includes/functions.php'; admin_required();
$id = (int)($_GET['id'] ?? 0); $p = ['nom' => '', 'categorie_id' => 0, 'description' => '', 'prix' => 0, 'stock' => 0, 'actif' => 1, 'image' => ''];
if ($id) { $s = db()->prepare('SELECT * FROM produits WHERE id = ?'); $s->execute([$id]); $p = $s->fetch(); if (!$p) go('produits.php'); }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $nom = trim($_POST['nom'] ?? ''); $cat = (int)($_POST['categorie_id'] ?? 0); $prix = max(0, (int)($_POST['prix'] ?? 0)); $stock = max(0, (int)($_POST['stock'] ?? 0));
  $desc = trim($_POST['description'] ?? ''); $actif = isset($_POST['actif']) ? 1 : 0; $image = $p['image'];
  if ($nom === '' || !$cat) $err = 'Indiquez au moins un nom et un rayon.';
  if (!$err && !empty($_FILES['image']['name'])) {
    $f = $_FILES['image']; $info = $f['error'] === UPLOAD_ERR_OK ? @getimagesize($f['tmp_name']) : false;
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$ext || $f['size'] > 2 * 1024 * 1024) $err = 'Image refusée : JPG, PNG ou WEBP, 2 Mo maximum.';
    else { $nouv = bin2hex(random_bytes(8)) . '.' . $ext; move_uploaded_file($f['tmp_name'], ROOT . '/uploads/' . $nouv);
      if ($image && is_file(ROOT . '/uploads/' . $image)) unlink(ROOT . '/uploads/' . $image); $image = $nouv; }
  }
  if (!$err) {
    if ($id) db()->prepare('UPDATE produits SET categorie_id=?, nom=?, description=?, prix=?, stock=?, actif=?, image=? WHERE id=?')->execute([$cat, $nom, $desc, $prix, $stock, $actif, $image, $id]);
    else db()->prepare('INSERT INTO produits (categorie_id, nom, description, prix, stock, actif, image) VALUES (?,?,?,?,?,?,?)')->execute([$cat, $nom, $desc, $prix, $stock, $actif, $image]);
    flash('Produit enregistré.'); go('produits.php');
  }
  $p = array_merge($p, ['nom' => $nom, 'categorie_id' => $cat, 'description' => $desc, 'prix' => $prix, 'stock' => $stock, 'actif' => $actif]);
}
$titre = $id ? 'Modifier le produit' : 'Nouveau produit'; require '_top.php'; ?>
<h1><?= e($titre) ?></h1><?php if ($err) echo '<p class="alert err">' . e($err) . '</p>'; ?>
<form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?>
<label>Nom<input name="nom" required value="<?= e($p['nom']) ?>"></label>
<label>Rayon<select name="categorie_id"><?php foreach (db()->query('SELECT * FROM categories ORDER BY id') as $c) echo '<option value="' . (int)$c['id'] . '"' . ($c['id'] == $p['categorie_id'] ? ' selected' : '') . '>MIXORA ' . e($c['nom']) . '</option>'; ?></select></label>
<label>Description<textarea name="description" rows="4"><?= e($p['description']) ?></textarea></label>
<label>Prix (FCFA)<input type="number" name="prix" min="0" value="<?= (int)$p['prix'] ?>"></label>
<label>Stock<input type="number" name="stock" min="0" value="<?= (int)$p['stock'] ?>"></label>
<label>Photo (JPG, PNG, WEBP, 2 Mo)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
<?php if ($p['image']) echo '<div style="max-width:160px">' . img($p) . '</div>'; ?>
<label><span><input type="checkbox" name="actif" style="width:auto" <?= $p['actif'] ? 'checked' : '' ?>> Visible dans la boutique</span></label>
<div class="row"><button class="btn">Enregistrer</button><a class="btn alt" href="produits.php">Annuler</a></div></form>
<?php require '_bottom.php'; ?>
