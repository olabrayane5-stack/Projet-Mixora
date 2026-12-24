<?php
/**
 * Générateur des visuels de démonstration des 14 produits MIXORA (WebP 1200x900).
 * Dessin vectoriel maison via GD, rendu en 2400x1800 puis réduit pour l'anticrénelage.
 * Usage (depuis n'importe où) : C:\xampp\php\php.exe boutique\database\seeders\visuels\generer_visuels_demo.php
 * Les fichiers sont écrits dans ce dossier, puis rattachés aux produits par ProductSeeder.
 */

$outDir = __DIR__;
$S = 2;
$W = 1200;
$H = 900;

$FONTS = [
    'serif' => 'C:\Windows\Fonts\georgia.ttf',
    'serif_b' => 'C:\Windows\Fonts\georgiab.ttf',
    'sans' => 'C:\Windows\Fonts\segoeui.ttf',
    'sans_b' => 'C:\Windows\Fonts\segoeuib.ttf',
];

function col($img, string $hex, int $alpha = 0): int
{
    $hex = ltrim($hex, '#');
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return imagecolorallocatealpha($img, $r, $g, $b, $alpha);
}

function mix(string $a, string $b, float $t): string
{
    $a = ltrim($a, '#'); $b = ltrim($b, '#');
    $out = '#';
    for ($i = 0; $i < 3; $i++) {
        $va = hexdec(substr($a, $i * 2, 2));
        $vb = hexdec(substr($b, $i * 2, 2));
        $out .= str_pad(dechex((int) round($va + ($vb - $va) * $t)), 2, '0', STR_PAD_LEFT);
    }
    return $out;
}

function rect($img, $x1, $y1, $x2, $y2, $color): void
{
    global $S;
    imagefilledrectangle($img, (int) round($x1 * $S), (int) round($y1 * $S), (int) round($x2 * $S), (int) round($y2 * $S), $color);
}

function ell($img, $cx, $cy, $w, $h, $color): void
{
    global $S;
    imagefilledellipse($img, (int) round($cx * $S), (int) round($cy * $S), (int) round($w * $S), (int) round($h * $S), $color);
}

function rr($img, $x1, $y1, $x2, $y2, $r, $color): void
{
    $r = min($r, ($x2 - $x1) / 2, ($y2 - $y1) / 2);
    rect($img, $x1 + $r, $y1, $x2 - $r, $y2, $color);
    rect($img, $x1, $y1 + $r, $x2, $y2 - $r, $color);
    ell($img, $x1 + $r, $y1 + $r, 2 * $r, 2 * $r, $color);
    ell($img, $x2 - $r, $y1 + $r, 2 * $r, 2 * $r, $color);
    ell($img, $x1 + $r, $y2 - $r, 2 * $r, 2 * $r, $color);
    ell($img, $x2 - $r, $y2 - $r, 2 * $r, 2 * $r, $color);
}

/** Rectangle arrondi évidé (contour). */
function rrOutline($img, $x1, $y1, $x2, $y2, $r, $thick, $color): void
{
    rr($img, $x1, $y1, $x2, $y2, $r, $color);
    // Le contour est approximé par 4 bandes + 4 anneaux : plus simple, on pose un liseré via 2 rounded rects.
    // (utilisé uniquement pour de fins liserés sur fond uni)
}

function poly($img, array $pts, $color): void
{
    global $S;
    $scaled = [];
    foreach ($pts as $p) {
        $scaled[] = (int) round($p[0] * $S);
        $scaled[] = (int) round($p[1] * $S);
    }
    imagefilledpolygon($img, $scaled, $color);
}

function line($img, $x1, $y1, $x2, $y2, $thick, $color): void
{
    global $S;
    imagesetthickness($img, max(1, (int) round($thick * $S)));
    imageline($img, (int) round($x1 * $S), (int) round($y1 * $S), (int) round($x2 * $S), (int) round($y2 * $S), $color);
    imagesetthickness($img, 1);
}

function arcLine($img, $cx, $cy, $w, $h, $start, $end, $thick, $color): void
{
    global $S;
    imagesetthickness($img, max(1, (int) round($thick * $S)));
    imagearc($img, (int) round($cx * $S), (int) round($cy * $S), (int) round($w * $S), (int) round($h * $S), $start, $end, $color);
    imagesetthickness($img, 1);
}

function ellOutline($img, $cx, $cy, $w, $h, $thick, $color): void
{
    global $S;
    imagesetthickness($img, max(1, (int) round($thick * $S)));
    imageellipse($img, (int) round($cx * $S), (int) round($cy * $S), (int) round($w * $S), (int) round($h * $S), $color);
    imagesetthickness($img, 1);
}

function text($img, string $fontKey, float $size, float $x, float $baseline, $color, string $str, string $align = 'left'): void
{
    global $S, $FONTS;
    $font = $FONTS[$fontKey];
    $px = $size * $S;
    $bbox = imagettfbbox($px, 0, $font, $str);
    $width = $bbox[2] - $bbox[0];
    $px_x = $x * $S;
    if ($align === 'center') {
        $px_x -= $width / 2;
    } elseif ($align === 'right') {
        $px_x -= $width;
    }
    imagettftext($img, $px, 0, (int) round($px_x), (int) round($baseline * $S), $color, $font, $str);
}

function star($img, $cx, $cy, $outer, $inner, $points, $color, float $rotation = -M_PI / 2): void
{
    $pts = [];
    for ($i = 0; $i < $points * 2; $i++) {
        $r = $i % 2 === 0 ? $outer : $inner;
        $a = $rotation + $i * M_PI / $points;
        $pts[] = [$cx + cos($a) * $r, $cy + sin($a) * $r];
    }
    poly($img, $pts, $color);
}

function canvas(string $bgTop, string $blob, string $accent = '#C9A227'): GdImage
{
    global $W, $H, $S;
    $img = imagecreatetruecolor($W * $S, $H * $S);
    imagealphablending($img, true);
    imagesavealpha($img, true);

    $cTopHex = ltrim($bgTop, '#');
    $cTop = [hexdec(substr($cTopHex, 0, 2)), hexdec(substr($cTopHex, 2, 2)), hexdec(substr($cTopHex, 4, 2))];
    $cBot = [251, 250, 246];
    for ($y = 0; $y < $H * $S; $y++) {
        $t = $y / ($H * $S);
        $r = (int) round($cTop[0] + ($cBot[0] - $cTop[0]) * $t);
        $g = (int) round($cTop[1] + ($cBot[1] - $cTop[1]) * $t);
        $b = (int) round($cTop[2] + ($cBot[2] - $cTop[2]) * $t);
        imageline($img, 0, $y, $W * $S, $y, imagecolorallocate($img, $r, $g, $b));
    }

    // Halo décoratif + cercle principal.
    ell($img, 600, 420, 700, 700, col($img, mix($blob, '#ffffff', 0.35)));
    ell($img, 600, 420, 560, 560, col($img, $blob));
    ell($img, 600, 420, 420, 420, col($img, mix($blob, '#ffffff', 0.28)));
    // Accents graphiques.
    ell($img, 900, 220, 120, 120, col($img, $accent, 100));
    ell($img, 300, 660, 58, 58, col($img, '#0F6B5C', 112));
    ell($img, 885, 655, 26, 26, col($img, $accent, 70));
    ellOutline($img, 600, 420, 596, 596, 2, col($img, '#ffffff', 90));
    // Ombre au sol.
    ell($img, 600, 700, 520, 72, col($img, '#1e2a26', 108));
    ell($img, 600, 698, 360, 40, col($img, '#1e2a26', 100));

    return $img;
}

function finish($img, string $slug, string $rayon, string $outDir): void
{
    global $W, $H, $S;
    $img1 = imagecreatetruecolor($W, $H);
    imagealphablending($img1, true);
    imagesavealpha($img1, true);
    imagecopyresampled($img1, $img, 0, 0, 0, 0, $W, $H, $W * $S, $H * $S);

    // Signature de marque et mention « visuel de démonstration » (canvas 1x).
    $prevScale = $S;
    $S = 1;
    line($img1, 64, 800, 120, 800, 3, col($img1, '#C9A227'));
    text($img1, 'serif_b', 27, 64, 842, col($img1, '#0F6B5C'), 'MIXORA');
    text($img1, 'sans', 15, 64, 868, col($img1, '#7d8a84'), 'Visuel de démonstration — à remplacer par la photo réelle');
    text($img1, 'sans_b', 14, 1136, 842, col($img1, '#8a7a3d'), mb_strtoupper($rayon), 'right');
    $S = $prevScale;

    imagewebp($img1, $outDir.'\\'.$slug.'.webp', 84);
    imagedestroy($img1);
    imagedestroy($img);
    echo "OK $slug\n";
}

// Palette
$EMERALD = '#0F6B5C';
$DEEP = '#0a4f44';
$EMERALD_L = '#14806d';
$GOLD = '#C9A227';
$GOLD_L = '#E3C765';
$GOLD_SOFT = '#f3e8c6';
$CREAM = '#F7F5EF';
$WHITE = '#FFFDF8';
$INK = '#1e2a26';
$TERRA = '#C4704F';
$BROWN = '#8B5E3C';

// ============================================================
// 1. Crème éclat visage (beaute)
// ============================================================
$img = canvas('#F8EFEA', '#F0DDD2');
$jarDark = col($img, '#D9CFBE');
$jar = col($img, '#FFFDF8');
rr($img, 470, 440, 730, 672, 42, $jarDark);
rr($img, 476, 446, 724, 666, 38, $jar);
// Reflet
rr($img, 494, 474, 510, 510, 8, col($img, '#EFE9DD'));
// Étiquette
rr($img, 486, 524, 714, 620, 16, col($img, $EMERALD));
text($img, 'serif_b', 22, 600, 566, col($img, $GOLD_SOFT), 'MIXORA', 'center');
text($img, 'sans_b', 12, 600, 592, col($img, '#ffffff'), 'CRÈME ÉCLAT VISAGE', 'center');
text($img, 'sans', 10, 600, 607, col($img, $GOLD_SOFT), 'Beauté du quotidien', 'center');
// Couvercle doré
rr($img, 448, 366, 752, 456, 28, col($img, '#A8871F'));
rr($img, 446, 362, 754, 446, 28, col($img, $GOLD));
rr($img, 474, 374, 726, 388, 7, col($img, $GOLD_L));
line($img, 464, 434, 736, 434, 3, col($img, '#A8871F'));
// Noix de karité
ell($img, 372, 654, 140, 100, col($img, '#6f4a2c'));
ell($img, 368, 646, 132, 92, col($img, $BROWN));
ell($img, 348, 630, 48, 28, col($img, '#a97b55'));
// Feuille
ell($img, 336, 584, 116, 44, col($img, $EMERALD));
line($img, 290, 584, 382, 584, 3, col($img, '#0a4f44'));
// Petite fleur
for ($i = 0; $i < 5; $i++) {
    $a = $i * 2 * M_PI / 5 - M_PI / 2;
    ell($img, 862 + cos($a) * 26, 606 + sin($a) * 26, 38, 38, col($img, '#FFFDF8'));
}
ell($img, 862, 606, 26, 26, col($img, $GOLD));
finish($img, 'creme-eclat-visage', 'Beauté', $outDir);

// ============================================================
// 2. Savon karité (beaute)
// ============================================================
$img = canvas('#F8EFEA', '#F0DDD2');
// Tissu wax
rr($img, 286, 596, 914, 716, 24, col($img, $EMERALD));
rr($img, 302, 608, 898, 704, 16, col($img, '#0c5f52'));
for ($x = 340; $x <= 860; $x += 65) {
    poly($img, [[$x, 628], [$x + 24, 656], [$x, 684], [$x - 24, 656]], col($img, ($x / 65) % 2 < 1 ? $GOLD : $GOLD_SOFT));
    poly($img, [[$x + 32, 642], [$x + 44, 656], [$x + 32, 670], [$x + 20, 656]], col($img, $GOLD_SOFT));
}
// Savon
rr($img, 424, 360, 776, 612, 48, col($img, '#D9C5A0'));
rr($img, 430, 366, 770, 604, 44, col($img, '#F4E8D2'));
rr($img, 458, 392, 742, 578, 32, col($img, '#FBF4E6'));
rr($img, 474, 408, 726, 562, 24, col($img, '#F7EDD9'));
text($img, 'serif_b', 38, 600, 500, col($img, '#B08F35'), 'KARITÉ', 'center');
text($img, 'sans_b', 13, 600, 530, col($img, '#9b8556'), 'SAVON ARTISANAL', 'center');
line($img, 548, 470, 652, 470, 2, col($img, '#D9C5A0'));
star($img, 600, 432, 15, 6, 5, col($img, $GOLD));
// Mousse
ell($img, 806, 366, 54, 54, col($img, '#FFFFFF'));
ell($img, 848, 332, 34, 34, col($img, '#FFFFFF'));
ell($img, 836, 408, 24, 24, col($img, '#FFFFFF'));
ell($img, 806, 366, 30, 30, col($img, '#F3EDE2'));
ellOutline($img, 806, 366, 54, 54, 2, col($img, '#E0D6C3'));
// Noix de karité
ell($img, 330, 500, 92, 70, col($img, '#6f4a2c'));
ell($img, 326, 494, 86, 64, col($img, $BROWN));
ell($img, 310, 482, 32, 18, col($img, '#a97b55'));
finish($img, 'savon-karite', 'Beauté', $outDir);

// ============================================================
// 3. Huile de coco (beaute)
// ============================================================
$img = canvas('#F7F0E8', '#EADBC6');
// Demi-noix de coco
ell($img, 846, 632, 190, 190, col($img, '#6f4a2c'));
ell($img, 846, 632, 164, 164, col($img, '#FFF9EC'));
ell($img, 846, 632, 54, 54, col($img, '#EADFC8'));
// Bouteille
rr($img, 566, 246, 634, 404, 16, col($img, '#EFD9A6'));
rr($img, 488, 380, 712, 678, 46, col($img, '#EFD9A6'));
rr($img, 500, 398, 700, 666, 40, col($img, '#E2AA3E'));
rr($img, 500, 462, 700, 670, 34, col($img, '#D89B2C'));
// Reflet bouteille
rr($img, 518, 418, 532, 464, 6, col($img, '#ffffff', 70));
// Bouchon
rr($img, 548, 200, 652, 262, 16, col($img, $DEEP));
rr($img, 558, 210, 642, 220, 5, col($img, $EMERALD_L));
// Étiquette
rr($img, 506, 468, 694, 600, 18, col($img, $GOLD));
rr($img, 512, 474, 688, 594, 14, col($img, '#FFFDF8'));
ell($img, 600, 506, 30, 30, col($img, $EMERALD));
text($img, 'serif_b', 18, 600, 546, col($img, $EMERALD), 'MIXORA', 'center');
text($img, 'sans_b', 10, 600, 566, col($img, '#7d8a84'), 'HUILE DE COCO VIERGE', 'center');
text($img, 'sans', 9, 600, 581, col($img, '#9b8556'), 'Presse à froid', 'center');
// Feuille de cocotier
ell($img, 328, 608, 130, 44, col($img, $EMERALD));
line($img, 278, 608, 382, 608, 3, col($img, $DEEP));
finish($img, 'huile-de-coco', 'Beauté', $outDir);

// ============================================================
// 4. Baume à lèvres (beaute)
// ============================================================
$img = canvas('#F8EFEA', '#F0DDD2');
// Bâton de baume
rr($img, 514, 300, 686, 448, 40, col($img, '#EFD3A6'));
rr($img, 514, 300, 686, 448, 40, col($img, '#E8C48F'));
rr($img, 530, 312, 560, 410, 14, col($img, '#F6E0BE'));
// Corps du tube
rr($img, 514, 424, 686, 668, 22, col($img, $DEEP));
rr($img, 514, 424, 686, 668, 22, col($img, $EMERALD));
rr($img, 514, 566, 686, 600, 6, col($img, $GOLD));
rr($img, 530, 444, 548, 540, 8, col($img, $EMERALD_L));
text($img, 'serif_b', 20, 600, 634, col($img, $GOLD_SOFT), 'MIXORA', 'center');
text($img, 'sans_b', 9, 600, 652, col($img, '#ffffff'), 'BAUME À LÈVRES', 'center');
// Bouchon posé à droite
rr($img, 736, 520, 842, 668, 22, col($img, '#A8871F'));
rr($img, 732, 514, 838, 662, 22, col($img, $GOLD));
rr($img, 748, 530, 764, 560, 6, col($img, $GOLD_L));
// Miel : alvéoles + goutte
for ($i = 0; $i < 3; $i++) {
    $cx = 356 + $i * 52;
    $cy = 626 + ($i % 2) * 22;
    $pts = [];
    for ($k = 0; $k < 6; $k++) {
        $a = M_PI / 6 + $k * M_PI / 3;
        $pts[] = [$cx + cos($a) * 26, $cy + sin($a) * 26];
    }
    poly($img, $pts, col($img, $GOLD, 40));
    $pts2 = [];
    for ($k = 0; $k < 6; $k++) {
        $a = M_PI / 6 + $k * M_PI / 3;
        $pts2[] = [$cx + cos($a) * 18, $cy + sin($a) * 18];
    }
    poly($img, $pts2, col($img, '#FFFDF8', 40));
}
ell($img, 356, 512, 40, 54, col($img, $GOLD));
poly($img, [[336, 512], [356, 468], [376, 512]], col($img, $GOLD));
ell($img, 348, 504, 10, 18, col($img, $GOLD_L));
finish($img, 'baume-a-levres', 'Beauté', $outDir);

// ============================================================
// 5. Bougie vanille (maison)
// ============================================================
$img = canvas('#F6F0E3', '#E9DFC5');
// Gousses de vanille
line($img, 300, 512, 400, 664, 16, col($img, '#4a2d17'));
line($img, 322, 470, 438, 616, 16, col($img, '#5B3A1E'));
line($img, 322, 470, 438, 616, 5, col($img, '#7A532E'));
// Fleur de vanille
for ($i = 0; $i < 5; $i++) {
    $a = $i * 2 * M_PI / 5 - M_PI / 2;
    ell($img, 852 + cos($a) * 30, 544 + sin($a) * 30, 46, 46, col($img, '#FFFDF8'));
}
ell($img, 852, 544, 28, 28, col($img, $GOLD));
// Pot en verre ambré
rr($img, 462, 412, 738, 672, 42, col($img, '#A96A2A'));
rr($img, 470, 420, 730, 664, 38, col($img, '#C98A3E'));
// Cire
rr($img, 484, 450, 716, 650, 30, col($img, '#F3DFC0'));
ell($img, 600, 460, 232, 44, col($img, '#F9ECD2'));
// Mèche + flamme
line($img, 600, 452, 600, 424, 4, col($img, $INK));
ell($img, 600, 376, 46, 78, col($img, '#F2B441'));
poly($img, [[578, 376], [600, 320], [622, 376]], col($img, '#F2B441'));
ell($img, 600, 388, 22, 42, col($img, '#FFE08A'));
// Étiquette
rr($img, 508, 522, 692, 624, 18, col($img, $GOLD));
rr($img, 514, 528, 686, 618, 14, col($img, '#FFFDF8'));
text($img, 'serif_b', 18, 600, 568, col($img, $EMERALD), 'MIXORA', 'center');
text($img, 'sans_b', 10, 600, 588, col($img, '#9b8556'), 'BOUGIE VANILLE', 'center');
text($img, 'sans', 9, 600, 603, col($img, '#7d8a84'), 'Cire végétale parfumée', 'center');
// Reflet
rr($img, 480, 440, 492, 470, 5, col($img, '#ffffff', 80));
// Lueur
ellOutline($img, 600, 372, 110, 130, 2, col($img, $GOLD, 95));
finish($img, 'bougie-vanille', 'Maison', $outDir);

// ============================================================
// 6. Coussin décoratif (maison)
// ============================================================
$img = canvas('#F6F0E3', '#E9DFC5');
// Coussins superposés : deuxième derrière (plus clair, décalé)
rr($img, 420, 300, 820, 700, 82, col($img, '#D9B85E'));
rr($img, 436, 316, 804, 684, 70, col($img, $GOLD_SOFT));
// Coussin principal émeraude
rr($img, 372, 286, 812, 706, 86, col($img, $DEEP));
rr($img, 384, 298, 800, 694, 78, col($img, $EMERALD));
// Motif wax géométrique
$goldSoft = col($img, $GOLD_SOFT);
$gold = col($img, $GOLD);
$terra = col($img, '#D98A68');
poly($img, [[592, 356], [728, 496], [592, 636], [456, 496]], $goldSoft);
poly($img, [[592, 390], [694, 496], [592, 602], [490, 496]], col($img, $EMERALD));
poly($img, [[592, 424], [660, 496], [592, 568], [524, 496]], $gold);
ell($img, 592, 496, 56, 56, col($img, $EMERALD));
star($img, 592, 496, 20, 8, 5, $goldSoft);
// Coins
poly($img, [[420, 330], [476, 330], [420, 386]], $terra);
poly($img, [[764, 330], [764, 386], [708, 330]], $gold);
poly($img, [[420, 662], [420, 606], [476, 662]], $gold);
poly($img, [[764, 662], [708, 662], [764, 606]], $terra);
// Petits losanges sur les bords
for ($i = 0; $i < 3; $i++) {
    foreach ([[420 + 40, 440 + $i * 40], [764 - 40, 440 + $i * 40]] as $pos) {
        poly($img, [[$pos[0], $pos[1] - 12], [$pos[0] + 12, $pos[1]], [$pos[0], $pos[1] + 12], [$pos[0] - 12, $pos[1]]], $goldSoft);
    }
}
// Pompons aux coins
foreach ([[372, 286], [812, 286], [372, 706], [812, 706]] as $p) {
    ell($img, $p[0], $p[1], 34, 34, col($img, $GOLD));
    ell($img, $p[0], $p[1], 16, 16, col($img, $GOLD_L));
}
finish($img, 'coussin-decoratif', 'Maison', $outDir);

// ============================================================
// 7. Ensemble de bols (cuisine)
// ============================================================
$img = canvas('#EEF3EF', '#D8E7E0');
// Bol du bas (terracotta)
ell($img, 600, 610, 430, 110, col($img, '#D98A68'));
imagefilledarc($img, 600 * 2, 610 * 2, 430 * 2, 260 * 2, 0, 180, col($img, $TERRA), IMG_ARC_PIE);
rect($img, 520, 690, 680, 704, col($img, '#A4553A'));
// Bol du milieu (crème)
ell($img, 600, 520, 360, 92, col($img, '#E6D7B8'));
imagefilledarc($img, 600 * 2, 520 * 2, 360 * 2, 220 * 2, 0, 180, col($img, '#F3E6CE'), IMG_ARC_PIE);
ell($img, 600, 520, 320, 70, col($img, '#FFF9EC'));
// Bol du haut (émeraude)
ell($img, 600, 430, 300, 78, col($img, $EMERALD_L));
imagefilledarc($img, 600 * 2, 430 * 2, 300 * 2, 190 * 2, 0, 180, col($img, $EMERALD), IMG_ARC_PIE);
ell($img, 600, 430, 264, 58, col($img, '#146f60'));
ell($img, 600, 438, 220, 40, col($img, '#0b5a4e'));
// Liserés dorés
ellOutline($img, 600, 430, 300, 78, 4, col($img, $GOLD_SOFT));
ellOutline($img, 600, 520, 360, 92, 4, col($img, $GOLD_L));
ellOutline($img, 600, 610, 430, 110, 4, col($img, $GOLD_SOFT));
finish($img, 'ensemble-de-bols', 'Cuisine', $outDir);

// ============================================================
// 8. Théière en verre (cuisine)
// ============================================================
$img = canvas('#EEF3EF', '#D8E7E0');
$glass = col($img, '#DCEBE6');
$glassL = col($img, '#EEF6F3');
// Poignée (arc gauche)
arcLine($img, 420, 520, 210, 250, 90, 270, 28, col($img, '#BFD8D0'));
arcLine($img, 420, 520, 210, 250, 90, 270, 16, $glassL);
// Corps
ell($img, 590, 520, 330, 330, col($img, '#BFD8D0'));
ell($img, 590, 520, 310, 310, $glass);
// Thé à l'intérieur
imagefilledarc($img, 590 * 2, 520 * 2, 270 * 2, 270 * 2, 0, 180, col($img, '#D9A441'), IMG_ARC_PIE);
ell($img, 590, 522, 270, 56, col($img, '#E8BC5C'));
// Reflet
arcLine($img, 590, 520, 250, 250, 200, 255, 8, col($img, '#ffffff', 90));
// Bec verseur
poly($img, [[720, 462], [862, 400], [850, 448], [812, 520], [730, 560]], col($img, '#BFD8D0'));
poly($img, [[732, 480], [840, 424], [836, 452], [790, 530], [730, 548]], $glass);
line($img, 846, 412, 862, 400, 4, col($img, $GOLD));
// Couvercle
ell($img, 590, 366, 200, 46, col($img, '#BFD8D0'));
ell($img, 590, 362, 184, 38, $glassL);
ell($img, 590, 338, 42, 42, col($img, $GOLD));
ell($img, 582, 330, 14, 14, col($img, $GOLD_L));
// Vapeur
arcLine($img, 600, 280, 46, 90, 200, 360, 6, col($img, '#B9CFC8'));
arcLine($img, 850, 330, 40, 80, 200, 360, 6, col($img, '#B9CFC8'));
// Tasse
ell($img, 884, 676, 190, 40, col($img, '#CBDFD7'));
ell($img, 884, 672, 170, 30, $glassL);
ell($img, 884, 650, 120, 100, col($img, $glassL));
imagefilledarc($img, 884 * 2, 650 * 2, 120 * 2, 100 * 2, 0, 180, col($img, '#F3E6CE'), IMG_ARC_PIE);
ell($img, 884, 650, 108, 32, col($img, '#D9A441'));
finish($img, 'theiere-en-verre', 'Cuisine', $outDir);

// ============================================================
// 9. Ventilateur rechargeable (electro)
// ============================================================
$img = canvas('#ECF1F4', '#D6E2EA');
// Base
rr($img, 508, 628, 692, 692, 30, col($img, $DEEP));
rr($img, 520, 636, 680, 664, 14, col($img, $EMERALD));
// Voyants de batterie
for ($i = 0; $i < 4; $i++) {
    ell($img, 572 + $i * 19, 676, 10, 10, col($img, $i < 3 ? $GOLD_L : '#0c5f52'));
}
// Pied
rr($img, 580, 552, 620, 646, 12, col($img, '#B9C6C3'));
// Tête
ell($img, 600, 402, 344, 344, col($img, '#B9C6C3'));
ell($img, 600, 402, 332, 332, col($img, $EMERALD));
ell($img, 600, 402, 304, 304, col($img, '#F7FBF9'));
// Pales (3 pétales)
for ($b = 0; $b < 3; $b++) {
    $base = -M_PI / 2 + $b * 2 * M_PI / 3;
    $pts = [];
    for ($i = 0; $i <= 10; $i++) {
        $t = $i / 10;
        $rad = 26 + $t * 112;
        $ang = $base + sin($t * M_PI) * 0.55 - 0.05;
        $pts[] = [600 + cos($ang) * $rad, 402 + sin($ang) * $rad];
    }
    for ($i = 10; $i >= 0; $i--) {
        $t = $i / 10;
        $rad = 26 + $t * 112;
        $ang = $base + sin($t * M_PI) * 0.55 + 0.30;
        $pts[] = [600 + cos($ang) * $rad, 402 + sin($ang) * $rad];
    }
    poly($img, $pts, col($img, $EMERALD_L));
}
// Grille
ellOutline($img, 600, 402, 240, 240, 3, col($img, '#BFD8D0'));
ellOutline($img, 600, 402, 180, 180, 3, col($img, '#BFD8D0'));
ellOutline($img, 600, 402, 118, 118, 3, col($img, '#BFD8D0'));
for ($i = 0; $i < 8; $i++) {
    $a = $i * M_PI / 4 + 0.2;
    line($img, 600 + cos($a) * 34, 402 + sin($a) * 34, 600 + cos($a) * 148, 402 + sin($a) * 148, 2, col($img, '#D3E2DD'));
}
// Moyeu
ell($img, 600, 402, 76, 76, col($img, $GOLD));
ell($img, 600, 402, 48, 48, col($img, $GOLD_L));
ell($img, 600, 402, 20, 20, col($img, $EMERALD));
finish($img, 'ventilateur-rechargeable', 'Électro', $outDir);

// ============================================================
// 10. Bouilloire électrique (electro)
// ============================================================
$img = canvas('#ECF1F4', '#D6E2EA');
$steel = col($img, '#C7D0CE');
$steelL = col($img, '#E8EEEC');
$steelD = col($img, '#A6B3B0');
// Socle
rr($img, 466, 646, 734, 702, 24, col($img, '#22302B'));
rr($img, 490, 656, 520, 668, 6, col($img, $GOLD));
// Poignée (arc droit)
arcLine($img, 688, 452, 210, 250, 270, 450, 30, col($img, '#22302B'));
arcLine($img, 688, 452, 196, 236, 270, 450, 12, col($img, '#3a4a44'));
// Corps
poly($img, [[478, 636], [512, 402], [688, 402], [722, 636]], col($img, $steelD));
rr($img, 496, 386, 704, 648, 52, $steel);
rr($img, 504, 398, 696, 630, 44, col($img, '#D4DCDA'));
// Reflet
rr($img, 530, 430, 552, 600, 12, col($img, '#F2F6F5'));
// Bandeau bas
rr($img, 498, 598, 702, 648, 26, col($img, '#2B3833'));
// Bec verseur
poly($img, [[504, 470], [386, 404], [398, 438], [420, 520], [508, 560]], $steelD);
poly($img, [[506, 484], [400, 420], [412, 440], [436, 514], [508, 548]], $steel);
// Couvercle
ell($img, 600, 390, 232, 42, col($img, '#9FAEAB'));
ell($img, 600, 384, 214, 36, $steelL);
ell($img, 600, 356, 46, 46, col($img, $INK));
ell($img, 592, 346, 14, 14, col($img, '#4a5a54'));
// Jauge d'eau
rr($img, 654, 448, 672, 570, 9, col($img, '#8FA6A2'));
rr($img, 658, 470, 668, 566, 5, col($img, '#BFE3F2'));
for ($i = 0; $i < 4; $i++) {
    line($img, 640, 486 + $i * 22, 650, 486 + $i * 22, 2, col($img, '#8FA6A2'));
}
// Vapeur
arcLine($img, 596, 300, 44, 86, 200, 360, 6, col($img, '#B9CFC8'));
arcLine($img, 820, 360, 36, 76, 200, 360, 6, col($img, '#B9CFC8'));
finish($img, 'bouilloire-electrique', 'Électro', $outDir);

// ============================================================
// 11. Sac à dos enfant (kids)
// ============================================================
$img = canvas('#F6F1E2', '#F0E0B8');
$blue = '#2D7FA3';
$blueD = '#1F5E7A';
$yellow = '#F2C14E';
// Bretelles
rr($img, 420, 330, 472, 622, 22, col($img, $blueD));
rr($img, 728, 330, 780, 622, 22, col($img, $blueD));
// Poignée
arcLine($img, 600, 318, 150, 150, 180, 360, 20, col($img, $blueD));
// Corps
rr($img, 440, 300, 760, 676, 92, col($img, $blueD));
rr($img, 448, 308, 752, 668, 86, col($img, $blue));
// Rabat
rr($img, 448, 308, 752, 420, 78, col($img, '#3B92B8'));
ell($img, 600, 420, 304, 42, col($img, '#3B92B8'));
// Boucle dorée
rr($img, 572, 392, 628, 438, 14, col($img, $GOLD));
rr($img, 584, 404, 616, 426, 7, col($img, $GOLD_SOFT));
// Poche avant
rr($img, 496, 478, 704, 648, 48, col($img, '#D9A62E'));
rr($img, 502, 484, 698, 642, 44, col($img, $yellow));
line($img, 522, 502, 678, 502, 5, col($img, '#D9A62E'));
// Étoiles décoratives
star($img, 528, 566, 26, 11, 5, col($img, $EMERALD));
star($img, 610, 548, 34, 14, 5, col($img, '#ffffff'));
star($img, 668, 604, 20, 8, 5, col($img, $EMERALD));
// Petites étoiles sur le rabat
star($img, 512, 360, 16, 7, 5, col($img, $GOLD_SOFT));
star($img, 690, 350, 13, 5, 5, col($img, $GOLD_SOFT));
finish($img, 'sac-a-dos-enfant', 'Kids', $outDir);

// ============================================================
// 12. Jeu de construction (kids)
// ============================================================
$img = canvas('#F6F1E2', '#F0E0B8');
$blocks = [
    // [x1,y1,x2,y2,couleur, lettre]
    [506, 540, 634, 662, $TERRA, 'A'],
    [646, 540, 774, 662, $EMERALD, 'B'],
    [386, 540, 494, 662, $GOLD, 'C'],
    [446, 420, 574, 530, '#3B7EA1', 'D'],
    [586, 420, 714, 530, $GOLD, 'E'],
    [506, 300, 634, 410, $EMERALD, 'F'],
    [646, 300, 730, 410, $TERRA, 'G'],
];
foreach ($blocks as [$x1, $y1, $x2, $y2, $c, $letter]) {
    rr($img, $x1, $y1, $x2, $y2, 16, col($img, mix($c, '#000000', 0.18)));
    rr($img, $x1 + 4, $y1 + 4, $x2 - 4, $y2 - 4, 13, col($img, $c));
    rr($img, $x1 + 16, $y1 + 14, $x2 - 16, $y1 + 30, 8, col($img, mix($c, '#ffffff', 0.30)));
    if ($x2 - $x1 >= 100) {
        text($img, 'serif_b', 34, ($x1 + $x2) / 2, $y2 - 26, col($img, '#FFFDF8'), $letter, 'center');
    }
}
// Toit triangulaire
poly($img, [[500, 290], [710, 290], [605, 190]], col($img, $GOLD));
poly($img, [[536, 278], [674, 278], [605, 216]], col($img, '#DDB548'));
// Blocs libres
rr($img, 250, 592, 340, 662, 14, col($img, '#3B7EA1'));
rr($img, 822, 592, 912, 662, 14, col($img, $GOLD));
ell($img, 286, 540, 70, 70, col($img, $TERRA));
star($img, 864, 540, 36, 15, 5, col($img, $EMERALD));
finish($img, 'jeu-de-construction', 'Kids', $outDir);

// ============================================================
// 13. Robe pagne élégante (mode)
// ============================================================
$img = canvas('#F4EEE8', '#E6D6C7');
// Cintre
arcLine($img, 600, 196, 46, 50, 200, 360, 7, col($img, $GOLD));
line($img, 600, 168, 600, 200, 6, col($img, $GOLD));
poly($img, [[600, 198], [478, 250], [722, 250]], col($img, '#B08F35'));
line($img, 482, 250, 718, 250, 10, col($img, $GOLD));
// Mannequin / silhouette soutien-gorge
// Corps de la robe (haut)
poly($img, [[508, 262], [692, 262], [660, 420], [540, 420]], col($img, $EMERALD));
// Encolure V
poly($img, [[560, 262], [600, 322], [640, 262]], col($img, '#E6D6C7'));
// Motif sur le haut
for ($y = 296; $y <= 396; $y += 34) {
    $half = 88 - ($y - 262) * 0.30;
    for ($k = -1; $k <= 1; $k++) {
        $cx = 600 + $k * 52;
        if (abs($cx - 600) <= $half - 14) {
            poly($img, [[$cx, $y - 12], [$cx + 12, $y], [$cx, $y + 12], [$cx - 12, $y]], col($img, $y % 68 === 26 ? $GOLD_SOFT : $GOLD_L));
        }
    }
}
// Ceinture dorée
rr($img, 534, 408, 666, 446, 14, col($img, '#A8871F'));
rr($img, 538, 410, 662, 440, 12, col($img, $GOLD));
ell($img, 600, 426, 44, 44, col($img, $DEEP));
ell($img, 600, 426, 26, 26, col($img, $GOLD_SOFT));
// Jupe évasée
poly($img, [[540, 440], [660, 440], [786, 704], [414, 704]], col($img, $EMERALD));
// Motifs de la jupe (losanges et bandes)
for ($row = 0; $row < 5; $row++) {
    $y = 492 + $row * 44;
    $half = 58 + ($y - 440) * 0.54;
    $n = (int) floor(($half * 2) / 62);
    for ($k = 0; $k < $n; $k++) {
        $x = 600 - $half + 28 + $k * (($half * 2 - 40) / max(1, $n - 1));
        $c = ($row + $k) % 3 === 0 ? $TERRA : ((($row + $k) % 3) === 1 ? $GOLD : $GOLD_SOFT);
        poly($img, [[$x, $y - 15], [$x + 16, $y], [$x, $y + 15], [$x - 16, $y]], col($img, $c));
    }
}
// Ourlet doré
poly($img, [[424, 688], [776, 688], [786, 706], [414, 706]], col($img, $GOLD));
line($img, 430, 686, 770, 686, 3, col($img, $GOLD_SOFT));
// Pli de lumière
poly($img, [[574, 452], [590, 452], [500, 690], [480, 690]], col($img, '#ffffff', 108));
finish($img, 'robe-pagne-elegante', 'Mode', $outDir);

// ============================================================
// 14. Sac à main cuir (mode)
// ============================================================
$img = canvas('#F4EEE8', '#E6D6C7');
$leather = '#B5713B';
$leatherL = '#C9844C';
$leatherD = '#8B5A2B';
// Anse
arcLine($img, 600, 430, 230, 250, 180, 360, 26, col($img, $leatherD));
arcLine($img, 600, 430, 214, 232, 180, 360, 10, col($img, '#A66B3C'));
// Corps du sac
rr($img, 408, 426, 792, 686, 54, col($img, $leatherD));
rr($img, 416, 420, 784, 680, 50, col($img, $leather));
// Rabat
rr($img, 416, 414, 784, 556, 52, col($img, $leatherD));
rr($img, 420, 418, 780, 546, 48, col($img, $leatherL));
// Couture
for ($x = 462; $x <= 738; $x += 18) {
    line($img, $x, 528, $x + 9, 528, 3, col($img, '#F3D9B8'));
}
// Fermoir doré
rr($img, 568, 518, 632, 582, 18, col($img, '#A8871F'));
rr($img, 572, 514, 628, 578, 16, col($img, $GOLD));
ell($img, 600, 546, 26, 26, col($img, $DEEP));
ell($img, 600, 546, 12, 12, col($img, $GOLD_L));
// Rabats latéraux
line($img, 446, 556, 446, 664, 4, col($img, $leatherD));
line($img, 754, 556, 754, 664, 4, col($img, $leatherD));
// Rivets dorés
foreach ([[440, 580], [760, 580], [440, 648], [760, 648]] as $p) {
    ell($img, $p[0], $p[1], 16, 16, col($img, $GOLD));
}
// Reflet
rr($img, 442, 444, 468, 456, 6, col($img, '#ffffff', 95));
finish($img, 'sac-a-main-cuir', 'Mode', $outDir);

echo "Terminé.\n";
