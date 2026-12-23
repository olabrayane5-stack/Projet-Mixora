<?php require 'includes/functions.php';
if (!cart()) go('panier.php');
$zones = db()->query('SELECT * FROM zones ORDER BY id')->fetchAll(); $err = ''; $v = $_POST;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $nom = trim($v['nom'] ?? ''); $tel = trim($v['telephone'] ?? ''); $mail = trim($v['email'] ?? '');
  $mode = ($v['mode'] ?? '') === 'retrait' ? 'retrait' : 'livraison'; $zid = (int)($v['zone'] ?? 0);
  $adr = trim($v['adresse'] ?? ''); $pay = in_array($v['paiement'] ?? '', PAIEMENTS, true) ? $v['paiement'] : '';
  $zone = null; foreach ($zones as $z) if ($z['id'] == $zid) $zone = $z;
  if ($nom === '' || !preg_match('/^[0-9+ ().-]{8,20}$/', $tel)) $err = 'Indiquez votre nom et un numéro de téléphone valide.';
  elseif ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) $err = 'Adresse e-mail invalide.';
  elseif ($mode === 'livraison' && (!$zone || $adr === '')) $err = 'Choisissez une zone et indiquez votre adresse de livraison.';
  elseif ($pay === '') $err = 'Choisissez un moyen de paiement.';
  if (!$err) {
    $pdo = db();
    try {
      $pdo->beginTransaction(); $lignes = []; $sous = 0;
      foreach (cart() as $id => $q) {
        $s = $pdo->prepare('SELECT * FROM produits WHERE id = ? AND actif = 1 FOR UPDATE'); $s->execute([$id]); $p = $s->fetch();
        if (!$p || $p['stock'] < $q) throw new Exception('Stock insuffisant pour « ' . ($p['nom'] ?? 'un produit') . ' ». Modifiez votre panier.');
        $lignes[] = [$p, $q]; $sous += $p['prix'] * $q;
      }
      $frais = 0;
      if ($mode === 'livraison') { $frais = (int)$zone['frais']; $seuil = (int)param('seuil_gratuit', 0); if ($seuil > 0 && $sous >= $seuil) $frais = 0; }
      $ref = 'MX' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
      $pdo->prepare('INSERT INTO commandes (reference, client_nom, telephone, email, mode, zone, adresse, paiement, sous_total, frais, total) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
          ->execute([$ref, $nom, $tel, $mail, $mode, $mode === 'livraison' ? $zone['nom'] : null, $mode === 'livraison' ? $adr : null, $pay, $sous, $frais, $sous + $frais]);
      $cid = $pdo->lastInsertId();
      foreach ($lignes as [$p, $q]) {
        $pdo->prepare('INSERT INTO commande_lignes (commande_id, produit_id, nom, prix, quantite) VALUES (?,?,?,?,?)')->execute([$cid, $p['id'], $p['nom'], $p['prix'], $q]);
        $pdo->prepare('UPDATE produits SET stock = stock - ? WHERE id = ?')->execute([$q, $p['id']]);
      }
      $pdo->commit(); unset($_SESSION['cart']); $_SESSION['derniere'] = $ref; go('confirmation.php?ref=' . $ref);
    } catch (Exception $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $err = $ex->getMessage(); }
  }
}
$titre = 'Commander'; require 'includes/header.php'; ?>
<main class="wrap page-main"><h1>Finaliser la commande</h1>
<?php if ($err) echo '<p class="alert err">' . e($err) . '</p>'; ?>
<form method="post" class="form"><?= csrf_field() ?>
<label>Nom complet<input name="nom" required value="<?= e($v['nom'] ?? '') ?>" autocomplete="name"></label>
<label>Téléphone (WhatsApp de préférence)<input name="telephone" required value="<?= e($v['telephone'] ?? '') ?>" autocomplete="tel"></label>
<label>E-mail (facultatif)<input type="email" name="email" value="<?= e($v['email'] ?? '') ?>" autocomplete="email"></label>
<label>Réception<select name="mode" id="mode"><option value="livraison">Livraison</option><option value="retrait"<?= ($v['mode'] ?? '') === 'retrait' ? ' selected' : '' ?>>Retrait en magasin (<?= e(param('horaires')) ?>)</option></select></label>
<div id="liv"><label>Zone de livraison<select name="zone"><?php foreach ($zones as $z) echo '<option value="' . (int)$z['id'] . '">' . e($z['nom']) . ' (' . fcfa($z['frais']) . ')</option>'; ?></select></label>
<label>Adresse de livraison<textarea name="adresse" rows="3"><?= e($v['adresse'] ?? '') ?></textarea></label></div>
<label>Paiement<select name="paiement"><?php foreach (PAIEMENTS as $m) echo '<option>' . e($m) . '</option>'; ?></select></label>
<p class="note">Le magasin vous contacte sur WhatsApp pour confirmer la commande et le paiement.</p>
<button class="btn">Envoyer la commande</button></form></main>
<script>var m=document.getElementById('mode'),l=document.getElementById('liv');function t(){l.style.display=m.value==='livraison'?'':'none'}m.onchange=t;t();</script>
<?php require 'includes/footer.php'; ?>
