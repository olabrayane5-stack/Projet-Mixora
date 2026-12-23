<?php require __DIR__ . '/../includes/functions.php';
if (!empty($_SESSION['admin'])) go('index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $s = db()->prepare('SELECT * FROM admins WHERE login = ?'); $s->execute([trim($_POST['login'] ?? '')]); $a = $s->fetch();
  if ($a && password_verify($_POST['mdp'] ?? '', $a['mot_de_passe'])) { session_regenerate_id(true); $_SESSION['admin'] = $a['id']; go('index.php'); }
  sleep(1); $err = 'Identifiant ou mot de passe incorrect.';
} ?>
<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Connexion – Administration MIXORA</title>
<link rel="stylesheet" href="<?= BASE ?>/assets/style.css"></head><body><main class="wrap page-main" style="max-width:420px">
<h1>Administration</h1><?php if ($err) echo '<p class="alert err">' . e($err) . '</p>'; ?>
<form method="post" class="form"><?= csrf_field() ?><label>Identifiant<input name="login" required autofocus></label><label>Mot de passe<input type="password" name="mdp" required></label><button class="btn">Se connecter</button></form></main></body></html>
