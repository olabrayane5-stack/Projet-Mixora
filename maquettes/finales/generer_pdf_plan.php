<?php
/**
 * Genere PLAN_DEVELOPPEMENT_V1.pdf a partir de PLAN_DEVELOPPEMENT_V1.txt
 * Sans dependance externe : ecrit le PDF directement (xref calcule a l'execution).
 *
 * Utilisation : C:\xampp\php\php.exe generer_pdf_plan.php
 */

$src = $argv[1] ?? __DIR__ . '/PLAN_DEVELOPPEMENT_V1.txt';
$dst = $argv[2] ?? __DIR__ . '/PLAN_DEVELOPPEMENT_V1.pdf';

if (!is_file($src)) {
    fwrite(STDERR, "Fichier introuvable : $src\n");
    exit(1);
}

$pageW  = 595.28;
$pageH  = 841.89;
$margin = 50.0;
$top    = 56.0;
$lh     = 13.0;
$fs     = 9.2;
$fsH    = 11.0;
$maxCh  = 98;

function win1252($s)
{
    $out = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
    return $out === false ? $s : $out;
}

function esc($s)
{
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
}

$raw = file($src, FILE_IGNORE_NEW_LINES);
if ($raw === false) {
    fwrite(STDERR, "Lecture impossible.\n");
    exit(1);
}

$lines = [];
foreach ($raw as $line) {
    $line = rtrim($line);
    if (preg_match('/^=+\s*$/', $line)) {
        continue;
    }
    $isHead = false;
    if (preg_match('/^(\d+\.\s+[A-Z]|MIXORA - PLAN|FIN DU PLAN)/', $line)) {
        $isHead = true;
    } elseif (preg_match('/^[A-G]\.\s+[A-ZÉÈÀÇ]/u', $line)) {
        $isHead = true;
    }

    $max = $isHead ? 82 : $maxCh;
    $words = preg_split('/\s+/', trim($line));
    $cur = '';
    foreach ($words as $w) {
        if ($cur === '') {
            $cur = $w;
        } elseif (mb_strlen($cur . ' ' . $w, 'UTF-8') <= $max) {
            $cur .= ' ' . $w;
        } else {
            $lines[] = ['text' => $cur, 'head' => $isHead];
            $cur = '   ' . $w;
        }
    }
    $lines[] = ['text' => $cur, 'head' => $isHead];
}

$perPage = (int) floor(($pageH - $top - 64) / $lh);
$pages = [];
$cur = [];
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

$contents = [];
foreach ($pages as $i => $pl) {
    $stream = "BT\n";
    $y = $pageH - $top;
    foreach ($pl as $l) {
        $size = $l['head'] ? $fsH : $fs;
        $font = $l['head'] ? 'F2' : 'F1';
        $stream .= sprintf("/%s %.2f Tf\n1 0 0 1 %.2f %.2f Tm (%s) Tj\n", $font, $size, $margin, $y, esc(win1252($l['text'])));
        $y -= $lh;
    }
    $stream .= "ET\n";
    $foot = 'MIXORA - Plan de developpement V1 - page ' . ($i + 1) . ' / ' . $pageCount;
    $stream .= "BT\n/F1 8 Tf\n0.45 0.45 0.45 rg\n1 0 0 1 " . $margin . " 30 Tm (" . esc(win1252($foot)) . ") Tj\nET\n";
    $contents[] = $stream;
}

$objs = [];
$objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
$objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
$objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

$kids = [];
$n = 5;
foreach ($contents as $stream) {
    $kids[] = $n . ' 0 R';
    $objs[$n] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $pageW . ' ' . $pageH . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . ($n + 1) . ' 0 R >>';
    $objs[$n + 1] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . 'endstream';
    $n += 2;
}
$objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $pageCount . ' >>';
ksort($objs);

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
$pdf .= "xref\n0 " . $count . "\n0000000000 65535 f \n";
for ($i = 1; $i <= $max; $i++) {
    $pdf .= isset($offsets[$i]) ? sprintf("%010d 00000 n \n", $offsets[$i]) : "0000000000 65535 f \n";
}
$pdf .= "trailer\n<< /Size " . $count . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF\n";

file_put_contents($dst, $pdf);
echo "PDF genere : $dst ($pageCount page(s), " . strlen($pdf) . " octets)\n";
