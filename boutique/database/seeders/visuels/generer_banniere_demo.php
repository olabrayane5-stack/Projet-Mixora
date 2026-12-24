<?php
/**
 * Générateur de la bannière de démonstration de l'accueil MIXORA (WebP 1600x900).
 * Compose un fond émeraude/or et un assemblage des visuels de démonstration des produits
 * (en attendant la photo réelle de la boutique, recette J17).
 * Usage : C:\xampp\php\php.exe boutique\database\seeders\visuels\generer_banniere_demo.php
 */

$srcDir = __DIR__;
$outFile = dirname(__DIR__, 3).'/public/images/accueil-banniere.webp';
if (! is_dir(dirname($outFile))) {
    mkdir(dirname($outFile), 0775, true);
}

$S = 2;
$W = 1600;
$H = 900;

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

function gdRect($img, float $x1, float $y1, float $x2, float $y2, int $color): void
{
    global $S;
    imagefilledrectangle($img, (int) round($x1 * $S), (int) round($y1 * $S), (int) round($x2 * $S), (int) round($y2 * $S), $color);
}

function gdRoundRect($img, float $x1, float $y1, float $x2, float $y2, float $r, int $color): void
{
    gdRect($img, $x1 + $r, $y1, $x2 - $r, $y2, $color);
    gdRect($img, $x1, $y1 + $r, $x2, $y2 - $r, $color);
    foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
        global $S;
        imagefilledellipse($img, (int) round($cx * $S), (int) round($cy * $S), (int) round(2 * $r * $S), (int) round(2 * $r * $S), $color);
    }
}

function gdCircle($img, float $cx, float $cy, float $d, int $color): void
{
    global $S;
    imagefilledellipse($img, (int) round($cx * $S), (int) round($cy * $S), (int) round($d * $S), (int) round($d * $S), $color);
}

$img = imagecreatetruecolor($W * $S, $H * $S);
imagealphablending($img, true);
imagesavealpha($img, true);

// Fond : dégradé émeraude profond vers émeraude de marque.
[$r1, $g1, $b1] = hexrgb('#083f37');
[$r2, $g2, $b2] = hexrgb('#127565');
for ($y = 0; $y < $H * $S; $y++) {
    $t = $y / ($H * $S);
    $r = (int) round($r1 + ($r2 - $r1) * $t);
    $g = (int) round($g1 + ($g2 - $g1) * $t);
    $b = (int) round($b1 + ($b2 - $b1) * $t);
    imageline($img, 0, $y, $W * $S, $y, imagecolorallocate($img, $r, $g, $b));
}

// Halos décoratifs discrets (or et blanc).
gdCircle($img, 1480, 70, 420, gdColor($img, '#c9a227', 96));
gdCircle($img, 1340, 820, 300, gdColor($img, '#ffffff', 112));
gdCircle($img, 210, 760, 340, gdColor($img, '#0a4f44', 40));
gdCircle($img, 520, 120, 190, gdColor($img, '#c9a227', 110));

// Panneau crème incliné derrière la mosaïque de visuels (côté droit).
$cream = gdColor($img, '#f7f5ef', 8);
gdRoundRect($img, 790, 70, 1570, 840, 46, gdColor($img, '#ffffff', 114));
gdRoundRect($img, 804, 84, 1556, 826, 40, $cream);

// Mosaïque 2x2 : extraits centrés des visuels de démonstration (sans la mention basse).
$tiles = [
    ['file' => 'creme-eclat-visage.webp', 'x' => 840, 'y' => 118],
    ['file' => 'theiere-en-verre.webp', 'x' => 1202, 'y' => 118],
    ['file' => 'sac-a-main-cuir.webp', 'x' => 840, 'y' => 448],
    ['file' => 'coussin-decoratif.webp', 'x' => 1202, 'y' => 448],
];
$tile = 318;
$radius = 30;
$border = 6;

foreach ($tiles as $t) {
    $path = $srcDir.'/'.$t['file'];
    if (! is_file($path)) {
        fwrite(STDERR, "Visuel manquant : {$path}\n");
        continue;
    }

    $src = imagecreatefromwebp($path);
    $sw = imagesx($src);
    $sh = imagesy($src);

    // Cadre blanc + ombre douce.
    gdRoundRect($img, $t['x'] - $border + 5, $t['y'] - $border + 10, $t['x'] + $tile + $border + 5, $t['y'] + $tile + $border + 10, $radius + $border, gdColor($img, '#062f29', 92));
    gdRoundRect($img, $t['x'] - $border, $t['y'] - $border, $t['x'] + $tile + $border, $t['y'] + $tile + $border, $radius + $border, gdColor($img, '#ffffff', 0));

    // Zone carrée centrée sur le produit (évite la bande de mention en bas).
    $crop = min($sw, (int) round($sh * 0.78));
    $sx = (int) round(($sw - $crop) / 2);
    $sy = (int) round(($sh * 0.82 - $crop) / 2);
    $sy = max(0, $sy);

    // Masque arrondi de la tuile.
    $mask = imagecreatetruecolor($tile * $S, $tile * $S);
    imagealphablending($mask, true);
    imagesavealpha($mask, true);
    imagefill($mask, 0, 0, imagecolorallocatealpha($mask, 0, 0, 0, 127));
    gdRoundRect($mask, 0, 0, $tile, $tile, $radius, gdColor($mask, '#ffffff', 0));

    $scaled = imagecreatetruecolor($tile * $S, $tile * $S);
    imagealphablending($scaled, true);
    imagesavealpha($scaled, true);
    imagefill($scaled, 0, 0, imagecolorallocatealpha($scaled, 0, 0, 0, 127));
    imagecopyresampled($scaled, $src, 0, 0, $sx, $sy, $tile * $S, $tile * $S, $crop, $crop);

    // Applique le masque : pixels opaques du masque conservés, sinon transparent.
    for ($py = 0; $py < $tile * $S; $py++) {
        for ($px = 0; $px < $tile * $S; $px++) {
            $alphaMask = (imagecolorat($mask, $px, $py) >> 24) & 0x7F;
            if ($alphaMask > 60) {
                imagesetpixel($scaled, $px, $py, imagecolorallocatealpha($scaled, 0, 0, 0, 127));
            }
        }
    }

    imagecopy($img, $scaled, $t['x'] * $S, $t['y'] * $S, 0, 0, $tile * $S, $tile * $S);
    imagedestroy($mask);
    imagedestroy($scaled);
    imagedestroy($src);
}

// Réduction anticrénelée vers 1600x900.
$final = imagecreatetruecolor($W, $H);
imagealphablending($final, true);
imagesavealpha($final, true);
imagecopyresampled($final, $img, 0, 0, 0, 0, $W, $H, $W * $S, $H * $S);
imagewebp($final, $outFile, 86);
imagedestroy($img);
imagedestroy($final);

echo "Bannière écrite : {$outFile}\n";
