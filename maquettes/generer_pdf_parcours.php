<?php
/**
 * Genere maquettes/parcours-commande.pdf a partir de parcours-commande.txt
 * Sans dependance externe : ecrit le PDF directement (xref calcule a l'execution).
 *
 * Utilisation : C:\xampp\php\php.exe generer_pdf_parcours.php
 */

$src = __DIR__ . '/parcours-commande.txt';
$dst = __DIR__ . '/parcours-commande.pdf';

if (!is_file($src)) {
    fwrite(STDERR, "Fichier introuvable : $src\n");
    exit(1);
}

// ---------------------------------------------------------------- parametres
$pageW  = 595.28;   // A4
$pageH  = 841.89;
$margin = 50.0;
$top    = 56.0;
$lh     = 13.5;     // interligne
$fs     = 9.5;      // taille du texte
$fsH    = 11.5;     // taille des titres
$maxCh  = 96;      // caracteres par ligne (texte normal)

// ---------------------------------------------------------------- encodage
function win1252($s)
{
    $out = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
    return $out === false ? $s : $out;
}

function esc($s)
{
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
}

// ---------------------------------------------------------------- lecture
$raw = file($src, FILE_IGNORE_NEW_LINES);
if ($raw === false) {
    fwrite(STDERR, "Lecture impossible.\n");
    exit(1);
}

$lines = []; // chaque element : ['text' => ..., 'head' => bool]
foreach ($raw as $line) {
    $line = rtrim($line);
    if (preg_match('/^=+\s*$/', $line)) {
        continue; // lignes de separation
    }
    $isHead = false;
    if (strpos($line, 'MIXORA - PARCOURS') === 0 || strpos($line, 'FIN DU DOCUMENT') === 0) {
        $isHead = true;
    } elseif (preg_match('/^\d+(\.\d+)*\.\s/', $line) && mb_strlen($line, 'UTF-8') <= 40) {
        $isHead = true;
    } elseif (preg_match('/^[A-G]\.\s+[A-ZÉÈÀÇ]/u', $line)) {
        $isHead = true;
    }

    // retour a la ligne automatique
    $max = $isHead ? 80 : $maxCh;
    $words = preg_split('/\s+/', trim($line));
    $cur = '';
    foreach ($words as $w) {
        if ($cur === '') {
            $cur = $w;
        } elseif (mb_strlen($cur . ' ' . $w, 'UTF-8') <= $max) {
            $cur .= ' ' . $w;
        } else {
            $lines[] = ['text' => $cur, 'head' => $isHead];
            $cur = '   ' . $w; // indentation de continuation
        }
    }
    $lines[] = ['text' => $cur, 'head' => $isHead];
}

// ---------------------------------------------------------------- pagination
$perPage = (int) floor(($pageH - $top - 64) / $lh);

$pages = [];
$cur = [];
$hUsed = 0;
foreach ($lines as $l) {
    if (count($cur) >= $perPage) {
        $pages[] = $cur;
        $cur = [];
    }
    $cur[] = $l;
}
if ($cur) {
    $pages[] = $cur;
}
$pageCount = count($pages);

// ---------------------------------------------------------------- contenu PDF
$contents = [];
foreach ($pages as $i => $pl) {
    $stream = "BT\n";
    $y = $pageH - $top;
    foreach ($pl as $l) {
        $size = $l['head'] ? $fsH : $fs;
        $font = $l['head'] ? 'F2' : 'F1';
        $txt = esc(win1252($l['text']));
        $stream .= sprintf("/%s %.2f Tf\n1 0 0 1 %.2f %.2f Tm (%s) Tj\n", $font, $size, $margin, $y, $txt);
        $y -= $lh;
    }
    $stream .= "ET\n";
    // pied de page
    $foot = 'MIXORA - Parcours de commande - page ' . ($i + 1) . ' / ' . $pageCount;
    $stream .= "BT\n/F1 8 Tf\n0.45 0.45 0.45 rg\n1 0 0 1 " . $margin . " 30 Tm (" . esc(win1252($foot)) . ") Tj\nET\n";
    $contents[] = $stream;
}

// ---------------------------------------------------------------- objets
$objs = [];
$objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
$objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
$objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

$kids = [];
$n = 5;
foreach ($contents as $stream) {
    $pageObj = $n;
    $contObj = $n + 1;
    $kids[] = $pageObj . ' 0 R';
    $objs[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $pageW . ' ' . $pageH . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contObj . ' 0 R >>';
    $objs[$contObj] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . 'endstream';
    $n += 2;
}
$objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $pageCount . ' >>';
ksort($objs);

// ---------------------------------------------------------------- assemblage
$pdf = "%PDF-1.4\n";
$offsets = [];
$max = max(array_keys($objs));
for ($i = 1; $i <= $max; $i++) {
    if (!isset($objs[$i])) {
        continue;
    }
    $offsets[$i] = strlen($pdf);
    $pdf .= $i . " 0 obj\n" . $objs[$i] . "\nendobj\n";
}

$xrefPos = strlen($pdf);
$count = $max + 1;
$pdf .= "xref\n0 " . $count . "\n";
$pdf .= "0000000000 65535 f \n";
for ($i = 1; $i <= $max; $i++) {
    if (isset($offsets[$i])) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    } else {
        $pdf .= "0000000000 65535 f \n";
    }
}
$pdf .= "trailer\n<< /Size " . $count . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF\n";

file_put_contents($dst, $pdf);
echo "PDF genere : $dst ($pageCount page(s), " . strlen($pdf) . " octets)\n";
