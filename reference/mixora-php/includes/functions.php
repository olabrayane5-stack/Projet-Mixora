<?php
require_once __DIR__ . '/../config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
define('ROOT', realpath(__DIR__ . '/..'));
define('BASE', rtrim(str_replace('\\', '/', substr(ROOT, strlen(realpath($_SERVER['DOCUMENT_ROOT'])))), '/'));
const STATUTS = ['nouvelle' => 'Nouvelle', 'confirmee' => 'Confirmée', 'preparation' => 'En préparation', 'pret' => 'Prête / en livraison', 'livree' => 'Livrée / retirée', 'annulee' => 'Annulée'];
const PAIEMENTS = ['MTN MoMo', 'Celtis Money', 'PayPal'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fcfa($n) { return number_format((int)$n, 0, ',', ' ') . ' FCFA'; }
function go($u) { header('Location: ' . $u); exit; }
function db() {
  static $p;
  if (!$p) $p = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
  return $p;
}
function param($k, $d = '') {
  static $c;
  if ($c === null) { $c = []; foreach (db()->query('SELECT cle, valeur FROM parametres') as $r) $c[$r['cle']] = $r['valeur']; }
  return $c[$k] ?? $d;
}
function csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_check() {
  if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); exit('Session expirée : rechargez la page.'); }
}
function flash($m = null) {
  if ($m !== null) { $_SESSION['flash'] = $m; return ''; }
  $f = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']); return $f;
}
function cart() { return $_SESSION['cart'] ?? []; }
function cart_count() { return array_sum(cart()); }
function wa($text = '') {
  $n = preg_replace('/\D/', '', param('whatsapp', '22900000000'));
  return 'https://wa.me/' . $n . ($text ? '?text=' . rawurlencode($text) : '');
}
function img($p) {
  if (!empty($p['image']) && is_file(ROOT . '/uploads/' . $p['image']))
    return '<img src="' . BASE . '/uploads/' . e($p['image']) . '" alt="' . e($p['nom']) . '" loading="lazy">';
  return '<div class="ph" aria-hidden="true">' . e(mb_substr($p['nom'], 0, 1)) . '</div>';
}
function card($p) {
  $u = BASE . '/produit.php?id=' . (int)$p['id'];
  $b = $p['stock'] > 0
    ? '<form method="post" action="' . BASE . '/panier.php">' . csrf_field() . '<input type="hidden" name="action" value="add"><input type="hidden" name="id" value="' . (int)$p['id'] . '"><button class="btn">Ajouter</button></form>'
    : '<span class="btn off">Épuisé</span>';
  return '<article class="p"><a href="' . $u . '">' . img($p) . '</a><div class="b"><small>MIXORA ' . e($p['cat']) . '</small><a class="t" href="' . $u . '">' . e($p['nom']) . '</a><span class="price">' . fcfa($p['prix']) . '</span>' . $b . '</div></article>';
}
function produits($where = '1', $args = [], $limit = 60) {
  $s = db()->prepare('SELECT p.*, c.nom AS cat FROM produits p JOIN categories c ON c.id = p.categorie_id WHERE p.actif = 1 AND ' . $where . ' ORDER BY p.id DESC LIMIT ' . (int)$limit);
  $s->execute($args); return $s->fetchAll();
}
function admin_required() { if (empty($_SESSION['admin'])) go(BASE . '/admin/login.php'); }

if (!is_file(ROOT . '/install.lock') && basename($_SERVER['SCRIPT_NAME']) !== 'install.php') go(BASE . '/install.php');
