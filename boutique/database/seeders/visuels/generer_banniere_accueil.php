<?php
/**
 * Génère la bannière de l'accueil (WebP 1600x900 + variante 800) à partir des
 * vraies photos produits déjà rattachées en base (rangées cosmétique),
 * sur le même panneau crème côté droit que l'ancienne démo.
 * Usage : C:\xampp\php\php.exe boutique\database\seeders\visuels\generer_banniere_accueil.php
 */

require dirname(__DIR__, 3).'/vendor/autoload.php';

$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

$W = 1600;
$H = 900;
$S = 2;

function hexrgb(string $hex): array
{
    $hex = ltrim($hex, '#');

    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

function gdColor($img, string $hex, int $alpha = 0): int
{
    [$r, $g, $b] = hexrgb($hex);

    return imagecolorallocatealpha($img, $r, $g, $b, $alpha);
}

function gdRoundRect($img, float $x1, float $y1, float $x2, float $y2, float $r, int $color): void
{
    global $S;
    imagefilledrectangle($img, (int) round($x1 * $S), (int) round($y1 * $S), (int) round($x2 * $S), (int) round($y2 * $S), $color);
    imagefilledrectangle($img, (int) round(($x1 + $r) * $S), (int) round($y1 * $S), (int) round(($x2 - $r) * $S), (int) round($y2 * $S), $color);
    imagefilledrectangle($img, (int) round($x1 * $S), (int) round(($y1 + $r) * $S), (int) round($x2 * $S), (int) round(($y2 - $r) * $S), $color);
    foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
        imagefilledellipse($img, (int) round($cx * $S), (int) round($cy * $S), (int) round(2 * $r * $S), (int) round(2 * $r * $S), $color);
    }
}

$img = imagecreatetruecolor($W * $S, $H * $S);
imagealphablending($img, true);
imagesavealpha($img, true);

// Fond : dégradé émeraude profond vers émeraude de marque.
[$r1, $g1, $b1] = hexrgb('#083f37');
[$r2, $g2, $b2] = hexrgb('#127565');
for ($y = 0; $y < $H * $S; $y++) {
    $t = $y / ($H * $S);
    imageline($img, 0, $y, $W * $S, $y, imagecolorallocate($img, (int) round($r1 + ($r2 - $r1) * $t), (int) round($g1 + ($g2 - $g1) * $t), (int) round($b1 + ($b2 - $b1) * $t)));
}

$cream = gdColor($img, '#f7f5ef', 8);
gdRoundRect($img, 790, 70, 1570, 840, 46, gdColor($img, '#ffffff', 114));
gdRoundRect($img, 804, 84, 1556, 826, 40, $cream);

// Mosaïque 2x2 des vraies photos produits (entières, centrées, fond blanc de la photo).
$tuiles = [
    ['slug' => 'nivea-boite-de-150ml-creme', 'x' => 840, 'y' => 118],
    ['slug' => 'savon-dove-barre-de-savon-creme-90-g', 'x' => 1202, 'y' => 118],
    ['slug' => 'colgate-tandpasta-compleet-75ml-extra-fris', 'x' => 840, 'y' => 448],
    ['slug' => 'fa-douche-kokosmelk-fles-van-250-ml', 'x' => 1202, 'y' => 448],
];

$tile = 318;
foreach ($tuiles as $t) {
    $product = Product::query()->where('slug', $t['slug'])->with('images')->first();

    if ($product === null || $product->images->isEmpty()) {
        fwrite(STDERR, "Photo introuvable pour le slug : {$t['slug']}\n");
        continue;
    }

    $chemin = Storage::disk('public')->path($product->images->first()->path);
    $src = @imagecreatefromstring((string) file_get_contents($chemin));

    if ($src === false) {
        fwrite(STDERR, "Image illisible : {$chemin}\n");
        continue;
    }

    $sw = imagesx($src);
    $sh = imagesy($src);
    $scale = min($tile / $sw, $tile / $sh);
    $dw = (int) round($sw * $scale);
    $dh = (int) round($sh * $scale);

    $tuileImg = imagecreatetruecolor($tile * $S, $tile * $S);
    imagealphablending($tuileImg, true);
    imagesavealpha($tuileImg, true);
    imagefill($tuileImg, 0, 0, imagecolorallocatealpha($tuileImg, 255, 255, 255, 0));
    imagecopyresampled(
        $tuileImg,
        $src,
        (int) round(($tile - $dw) / 2 * $S),
        (int) round(($tile - $dh) / 2 * $S),
        0,
        0,
        $dw * $S,
        $dh * $S,
        $sw,
        $sh
    );

    imagecopy($img, $tuileImg, (int) round($t['x'] * $S), (int) round($t['y'] * $S), 0, 0, $tile * $S, $tile * $S);
    imagedestroy($src);
    imagedestroy($tuileImg);
}

$final = imagecreatetruecolor($W, $H);
imagealphablending($final, true);
imagesavealpha($final, true);
imagecopyresampled($final, $img, 0, 0, 0, 0, $W, $H, $W * $S, $H * $S);
imagedestroy($img);

$outFile = dirname(__DIR__, 3).'/public/images/accueil-banniere.webp';
imagewebp($final, $outFile, 86);

$small = imagecreatetruecolor(800, 450);
imagealphablending($small, true);
imagesavealpha($small, true);
imagecopyresampled($small, $final, 0, 0, 0, 0, 800, 450, $W, $H);
imagewebp($small, dirname(__DIR__, 3).'/public/images/accueil-banniere-800.webp', 82);

imagedestroy($final);
imagedestroy($small);

echo "Bannière réelle écrite : {$outFile}\n";
