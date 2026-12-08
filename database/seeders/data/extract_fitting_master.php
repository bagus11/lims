<?php
// Ekstrak struktur master fitting (jenis, simbol, ukuran) dari lembar QC.
require '/Users/f/Developer/pralon/lims/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$file = '/Users/f/Downloads/FITTING 2026.xlsx';
$skip = ['Sheet1', 'KOSONG', 'INSPECTION REPORT'];
$idColumns = ['NO', 'TANGGAL', 'TANGAL', 'PRODUK', 'SIZE', 'JUMLAH', 'STANDARD', 'STANDAR', 'STANDART', 'NOPP', 'NO.PP', 'CUSTOMER', 'OPERATOR'];

$reader = IOFactory::createReaderForFile($file);
$reader->setReadDataOnly(true);
$spreadsheet = $reader->load($file);

$out = [];
$failed = [];
$usedCodes = [];
$renamed = [];
foreach ($spreadsheet->getAllSheets() as $sheet) {
    $title = trim($sheet->getTitle());
    if (in_array($title, $skip, true)) {
        continue;
    }

    $headerRow = null;
    $cells = [];
    for ($r = 1; $r <= 30; $r++) {
        $row = [];
        for ($c = 1; $c <= 24; $c++) {
            $row[$c] = trim((string) $sheet->getCellByColumnAndRow($c, $r)->getFormattedValue());
        }
        $joined = mb_strtoupper(implode('|', $row));
        if ((str_contains($joined, 'TANGGAL') || str_contains($joined, 'TANGAL')) && str_contains($joined, 'PRODUK')) {
            $headerRow = $r;
            $cells = $row;
            break;
        }
    }

    if (!$headerRow) {
        $failed[] = $title . ' (header tak ketemu)';
        continue;
    }

    $sizeColumn = null;
    $symbols = [];
    $seenIdentity = false;
    foreach ($cells as $c => $value) {
        if ($value === '') {
            continue;
        }
        $normalized = mb_strtoupper(preg_replace('/\s+/', '', $value));
        if ($normalized === 'SIZE') {
            $sizeColumn = $c;
        }
        if ($normalized === 'KETERANGAN') {
            break;
        }
        if (in_array($normalized, $idColumns, true)) {
            $seenIdentity = true;
            continue;
        }
        if ($seenIdentity) {
            $symbols[$c] = $value;
        }
    }

    if (!$symbols || !$sizeColumn) {
        $failed[] = $title . ' (simbol/ukuran tak terbaca)';
        continue;
    }

    $sizes = [];
    for ($r = $headerRow + 1; $r <= $sheet->getHighestRow(); $r++) {
        $size = trim((string) $sheet->getCellByColumnAndRow($sizeColumn, $r)->getFormattedValue());
        if ($size !== '') {
            $sizes[mb_strtoupper($size)] = true;
        }
    }

    // Dua sheet bisa bernama sama persis setelah di-trim (mis. "DOUBLE NIPLE"
    // dan "DOUBLE NIPLE ") padahal simbolnya BERBEDA. Jangan digabung diam-
    // diam: beri penanda urutan dan laporkan, biar QC yang memutuskan.
    $code = trim(mb_strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $title)), '-');
    $name = $title;
    if (isset($usedCodes[$code])) {
        $usedCodes[$code]++;
        $renamed[] = $title . ' -> ' . $code . '-' . $usedCodes[$code];
        $code = $code . '-' . $usedCodes[$code];
        $name = $title . ' (' . substr($code, strrpos($code, '-') + 1) . ')';
    } else {
        $usedCodes[$code] = 1;
    }

    $order = 0;
    $out[] = [
        'code' => $code,
        'name' => $name,
        'symbols' => array_map(function ($symbol) use (&$order) {
            return ['symbol' => $symbol, 'order' => ++$order];
        }, array_values($symbols)),
        // kunci array PHP yang berupa angka ("63") otomatis jadi integer;
        // dikembalikan ke string supaya pencocokan ukuran saat import konsisten
        'sizes' => array_map('strval', array_keys($sizes)),
    ];
}

file_put_contents(
    '/Users/f/Developer/pralon/lims/database/seeders/data/fitting_master.json',
    json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
);

echo 'jenis=' . count($out)
    . ' simbol=' . array_sum(array_map(fn ($f) => count($f['symbols']), $out))
    . ' ukuran=' . array_sum(array_map(fn ($f) => count($f['sizes']), $out)) . PHP_EOL;
echo $failed ? ('SHEET GAGAL DIKENALI: ' . implode(', ', $failed) . PHP_EOL) : "semua sheet terbaca\n";

// cek kode unik
$codes = array_column($out, 'code');
$dupes = array_keys(array_filter(array_count_values($codes), fn ($n) => $n > 1));
echo $dupes ? ('KODE KEMBAR: ' . implode(', ', $dupes) . PHP_EOL) : "kode unik semua\n";
echo $renamed ? ('SHEET BERNAMA KEMBAR (dibedakan): ' . implode('; ', $renamed) . PHP_EOL) : "tidak ada nama kembar\n";
