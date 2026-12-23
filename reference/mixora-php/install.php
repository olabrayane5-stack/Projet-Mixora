<?php require __DIR__ . '/includes/functions.php';
if (is_file(ROOT . '/install.lock')) { exit('Le site est déjà installé. Connectez-vous sur <a href="' . BASE . '/admin/">l’administration</a>.'); }
$err = ''; $ok = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $login = trim($_POST['login'] ?? ''); $mdp = $_POST['mdp'] ?? '';
  if ($login === '' || strlen($mdp) < 8) $err = 'Choisissez un identifiant et un mot de passe d’au moins 8 caractères.';
  else try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
    $pdo->exec('USE `' . DB_NAME . '`');
    $sql = [
      'CREATE TABLE IF NOT EXISTS categories (id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(60) NOT NULL, description VARCHAR(120) NOT NULL DEFAULT \'\')',
      'CREATE TABLE IF NOT EXISTS produits (id INT AUTO_INCREMENT PRIMARY KEY, categorie_id INT NOT NULL, nom VARCHAR(150) NOT NULL, description TEXT, prix INT NOT NULL DEFAULT 0, stock INT NOT NULL DEFAULT 0, image VARCHAR(100) DEFAULT NULL, actif TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (categorie_id) REFERENCES categories(id))',
      'CREATE TABLE IF NOT EXISTS zones (id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(80) NOT NULL, frais INT NOT NULL DEFAULT 0)',
      'CREATE TABLE IF NOT EXISTS commandes (id INT AUTO_INCREMENT PRIMARY KEY, reference VARCHAR(20) NOT NULL UNIQUE, client_nom VARCHAR(120) NOT NULL, telephone VARCHAR(30) NOT NULL, email VARCHAR(120) DEFAULT \'\', mode ENUM(\'livraison\',\'retrait\') NOT NULL, zone VARCHAR(80) DEFAULT NULL, adresse TEXT, paiement VARCHAR(30) NOT NULL, sous_total INT NOT NULL, frais INT NOT NULL DEFAULT 0, total INT NOT NULL, statut ENUM(\'nouvelle\',\'confirmee\',\'preparation\',\'pret\',\'livree\',\'annulee\') NOT NULL DEFAULT \'nouvelle\', note TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)',
      'CREATE TABLE IF NOT EXISTS commande_lignes (id INT AUTO_INCREMENT PRIMARY KEY, commande_id INT NOT NULL, produit_id INT DEFAULT NULL, nom VARCHAR(150) NOT NULL, prix INT NOT NULL, quantite INT NOT NULL, FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE, FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE SET NULL)',
      'CREATE TABLE IF NOT EXISTS admins (id INT AUTO_INCREMENT PRIMARY KEY, login VARCHAR(50) NOT NULL UNIQUE, mot_de_passe VARCHAR(255) NOT NULL)',
      'CREATE TABLE IF NOT EXISTS parametres (cle VARCHAR(40) PRIMARY KEY, valeur TEXT)',
    ];
    foreach ($sql as $q) $pdo->exec($q);
    $cats = ['Beauté' => 'Soins, parfums, maquillage', 'Maison' => 'Déco, linge, rangement', 'Cuisine' => 'Ustensiles, vaisselle', 'Électro' => 'Petit et gros électroménager', 'Kids' => 'Jouets, vêtements enfants', 'Mode' => 'Pour toute la famille'];
    $ci = $pdo->prepare('INSERT INTO categories (nom, description) VALUES (?, ?)'); $ids = [];
    foreach ($cats as $n => $d) { $ci->execute([$n, $d]); $ids[$n] = $pdo->lastInsertId(); }
    foreach (['Porto-Novo' => 1000, 'Cotonou' => 1500, 'Autres villes du Bénin' => 3000] as $n => $f) $pdo->prepare('INSERT INTO zones (nom, frais) VALUES (?, ?)')->execute([$n, $f]);
    foreach (['whatsapp' => '22900000000', 'adresse' => 'Porto-Novo, Bénin', 'horaires' => 'Tous les jours, 08h à 21h', 'seuil_gratuit' => '0'] as $k => $v) $pdo->prepare('INSERT INTO parametres (cle, valeur) VALUES (?, ?)')->execute([$k, $v]);
    $ex = [['Sérum éclat', 'Beauté', 8500], ['Parfum d’ambre', 'Beauté', 15000], ['Set de coussins', 'Maison', 12000], ['Lampe de chevet', 'Maison', 9000], ['Casseroles inox', 'Cuisine', 22000], ['Service de verres', 'Cuisine', 7500], ['Mixeur 1,5 L', 'Électro', 28000], ['Ventilateur sur pied', 'Électro', 24000], ['Puzzle en bois', 'Kids', 5500], ['Ensemble enfant', 'Kids', 10000], ['Robe wax', 'Mode', 18000], ['Chemise lin', 'Mode', 14000]];
    foreach ($ex as $p) $pdo->prepare('INSERT INTO produits (categorie_id, nom, description, prix, stock) VALUES (?,?,?,?,20)')->execute([$ids[$p[1]], $p[0], 'Produit d’exemple, à remplacer par un vrai produit.', $p[2]]);
    $pdo->prepare('INSERT INTO admins (login, mot_de_passe) VALUES (?, ?)')->execute([$login, password_hash($mdp, PASSWORD_DEFAULT)]);
    file_put_contents(ROOT . '/install.lock', date('c')); $ok = true;
  } catch (Exception $ex) { $err = 'Erreur : ' . $ex->getMessage() . ' (WAMP est-il démarré en vert ? Vérifiez config.php.)'; }
}
?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Installation MIXORA</title><link rel="stylesheet" href="<?= BASE ?>/assets/style.css"></head><body>
<main class="wrap page-main" style="max-width:520px"><h1>Installation de MIXORA</h1>
<?php if ($ok): ?><p class="alert">Installation terminée. Base, rayons, zones et produits d’exemple créés.</p><p><a class="btn" href="<?= BASE ?>/admin/">Ouvrir l’administration</a> <a class="btn alt" href="<?= BASE ?>/">Voir le site</a></p>
<?php else: ?><p>Crée la base <strong><?= e(DB_NAME) ?></strong> et le compte administrateur.</p><?php if ($err) echo '<p class="alert err">' . e($err) . '</p>'; ?>
<form method="post" class="form"><label>Identifiant administrateur<input name="login" required value="admin"></label><label>Mot de passe (8 caractères minimum)<input type="password" name="mdp" required minlength="8"></label><button class="btn">Installer</button></form><?php endif; ?></main></body></html>
