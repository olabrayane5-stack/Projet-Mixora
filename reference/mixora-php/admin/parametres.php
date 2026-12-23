<?php require_once __DIR__ . '/../includes/functions.php'; admin_required(); $pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check(); $a = $_POST['action'] ?? '';
  if ($a === 'params') {
    foreach (['whatsapp' => preg_replace('/\D/', '', $_POST['whatsapp'] ?? ''), 'adresse' => trim($_POST['adresse'] ?? ''), 'horaires' => trim($_POST['horaires'] ?? ''), 'seuil_gratuit' => (string)max(0, (int)($_POST['seuil_gratuit'] ?? 0))] as $k => $v)
      $pdo->prepare('REPLACE INTO parametres (cle, valeur) VALUES (?, ?)')->execute([$k, $v]);
    flash('Réglages enregistrés.');
  }
  if ($a === 'zone') { $pdo->prepare('UPDATE zones SET nom = ?, frais = ? WHERE id = ?')->execute([trim($_POST['nom']), max(0, (int)$_POST['frais']), (int)$_POST['id']]); flash('Zone mise à jour.'); }
  if ($a === 'zone_add' && trim($_POST['nom'] ?? '') !== '') { $pdo->prepare('INSERT INTO zones (nom, frais) VALUES (?, ?)')->execute([trim($_POST['nom']), max(0, (int)$_POST['frais'])]); flash('Zone ajoutée.'); }
  if ($a === 'zone_del') { $pdo->prepare('DELETE FROM zones WHERE id = ?')->execute([(int)$_POST['id']]); flash('Zone supprimée.'); }
  if ($a === 'mdp') {
    $s = $pdo->prepare('SELECT mot_de_passe FROM admins WHERE id = ?'); $s->execute([$_SESSION['admin']]);
    if (!password_verify($_POST['ancien'] ?? '', (string)$s->fetchColumn())) flash('Ancien mot de passe incorrect.');
    elseif (strlen($_POST['nouveau'] ?? '') < 8) flash('Le nouveau mot de passe doit faire au moins 8 caractères.');
    else { $pdo->prepare('UPDATE admins SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($_POST['nouveau'], PASSWORD_DEFAULT), $_SESSION['admin']]); flash('Mot de passe changé.'); }
  }
  go('parametres.php');
}
$titre = 'Réglages'; require '_top.php'; ?>
<h1>Réglages</h1><h2>Magasin</h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="params">
<label>WhatsApp avec indicatif, sans + (ex : 22901000000)<input name="whatsapp" value="<?= e(param('whatsapp')) ?>"></label>
<label>Adresse<input name="adresse" value="<?= e(param('adresse')) ?>"></label>
<label>Horaires<input name="horaires" value="<?= e(param('horaires')) ?>"></label>
<label>Livraison offerte dès (FCFA, 0 = jamais)<input type="number" name="seuil_gratuit" min="0" value="<?= (int)param('seuil_gratuit', 0) ?>"></label>
<button class="btn">Enregistrer</button></form>
<h2 style="margin-top:32px">Zones et frais de livraison</h2>
<div class="tbl-wrap"><table class="tbl"><tbody>
<?php foreach ($pdo->query('SELECT * FROM zones ORDER BY id') as $z): ?><tr><td colspan="3"><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$z['id'] ?>">
<input name="nom" value="<?= e($z['nom']) ?>" style="max-width:260px"><input type="number" name="frais" min="0" value="<?= (int)$z['frais'] ?>" style="max-width:140px"> FCFA
<button class="btn alt" name="action" value="zone">Enregistrer</button><button class="btn alt" name="action" value="zone_del" onclick="return confirm('Supprimer cette zone ?')">Supprimer</button></form></td></tr><?php endforeach; ?>
<tr><td colspan="3"><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="zone_add"><input name="nom" placeholder="Nouvelle zone" style="max-width:260px"><input type="number" name="frais" min="0" value="0" style="max-width:140px"> FCFA <button class="btn">Ajouter</button></form></td></tr></tbody></table></div>
<h2 style="margin-top:32px">Mot de passe administrateur</h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="mdp"><label>Ancien mot de passe<input type="password" name="ancien" required></label><label>Nouveau mot de passe<input type="password" name="nouveau" required minlength="8"></label><button class="btn">Changer</button></form>
<?php require '_bottom.php'; ?>
