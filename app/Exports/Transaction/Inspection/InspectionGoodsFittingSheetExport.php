<?php

namespace App\Exports\Transaction\Inspection;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

/**
 * Excel per-shift Inspeksi Fitting — padanan dari report PDF
 * (report_inspection_goods_fitting.blade.php, form QC 01/QC/12.1999 Rev.00).
 *
 * Tiap entry jadi satu BLOK yang ditumpuk ke bawah: baris judul jenis+ukuran,
 * dua baris identitas, lalu tabel simbol × sample dengan baris SPEC, keterangan,
 * dan lampiran gambar. Blok per entry dipakai (bukan kolom per entry seperti
 * lembar BE/TS) karena satu shift bisa berisi jenis fitting berbeda yang simbol
 * dan jumlah sample-nya tidak sama — kalau dijadikan kolom, barisnya tidak
 * pernah sejajar.
 *
 * Spesifikasi boleh kosong: simbol tanpa spec dicetak "-" pada baris SPEC dan
 * nilainya tidak pernah ditandai merah.
 */
class InspectionGoodsFittingSheetExport extends NativeReportExport
{
    private $entries;
    private $detail;
    private $headers;
    private $approval;
    private $setApproval;
    private $tempDir;

    /** @var string[] berkas sementara lampiran, dibersihkan sapuan berikutnya */
    private $tempFiles = [];

    private const OUT_FILL = 'FFF8D7DA';  // merah muda untuk hasil di luar spec
    private const HEAD_FILL = 'FF26577C'; // biru judul tabel, sama dengan PDF
    private const IMAGE_HEIGHT = 120;
    private const MAX_IMAGES = 4;

    public function __construct($entries, $detail, $headers, $approval, $setApproval, string $tempDir = null)
    {
        // Pemanggil mengirim Collection; di sini selalu array berindeks supaya
        // $entries[0] aman. approval boleh '' (belum ada chain) → jadikan [].
        $this->entries = $entries instanceof \Illuminate\Support\Collection
            ? $entries->values()->all() : array_values((array) $entries);
        $this->detail = $detail;
        $this->headers = $headers;
        $this->approval = is_iterable($approval) ? $approval : [];
        $this->setApproval = is_iterable($setApproval) ? $setApproval : [];
        $this->tempDir = $tempDir ?: storage_path('app/tmp-export');
    }

    public function title(): string
    {
        return 'FITTING ' . str_replace('/', '-', $this->detail->detail_inspection_code);
    }

    private function col(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }

    /** Hilangkan nol berekor supaya 2.4000 tampil 2.4, sama seperti PDF. */
    private function fmt($value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');
    }

    protected function build(): void
    {
        $widest = 1;
        foreach ($this->entries as $entry) {
            $widest = max($widest, count($entry['symbols']));
        }
        $lastCol = $this->col(1 + $widest);

        $r = $this->row(['INSPECTION REPORT — FITTING']);
        $this->merge("A{$r}:{$lastCol}{$r}");
        $this->bold("A{$r}:A{$r}");
        $this->center("A{$r}:A{$r}");
        $this->fontSize("A{$r}:A{$r}", 13);

        $this->infoRows([
            'Tanggal : ' . \Carbon\Carbon::parse($this->detail->created_at)->format('d F Y'),
            'Shift : ' . $this->detail->shift,
            'No : ' . $this->detail->detail_inspection_code,
            'Lokasi : ' . ($this->headers->locationRelation->name ?? ''),
        ], 1 + $widest, true);
        $this->row([]);

        foreach ($this->entries as $entry) {
            $this->buildEntry($entry);
            $this->row([]);
        }

        $this->buildSignature();

        $this->colWidth('A', 22);
        for ($i = 0; $i < $widest; $i++) {
            $this->colWidth($this->col(2 + $i), 12);
        }
    }

    private function buildEntry(array $entry): void
    {
        $symbols = $entry['symbols'];
        $count = max(count($symbols), 1);
        $lastCol = $this->col(1 + $count);

        $heading = $entry['jenis'] . ($entry['size'] ? ' — ' . $entry['size'] : '');
        $r = $this->row([$heading]);
        $this->merge("A{$r}:{$lastCol}{$r}");
        $this->bold("A{$r}:A{$r}");
        $this->fontSize("A{$r}:A{$r}", 11);

        $pairs = [
            'Jumlah' => $entry['qty'], 'Standard' => $entry['standard'],
            'No. PP' => $entry['no_pp'], 'Customer' => $entry['customer'],
            'Inspector' => $entry['inspector'], 'Jam' => $entry['time'],
            'Kode' => $entry['inspection_sub_detail'], 'Dibuat oleh' => $entry['created_by'],
        ];
        $info = [];
        foreach ($pairs as $label => $value) {
            $info[] = $label . ' : ' . ($value !== null && $value !== '' ? $value : '-');
        }
        $this->infoRows($info, 1 + $count);

        // Kepala tabel: satu kolom per simbol, satuan ikut di judulnya.
        $head = ['HASIL PENGUKURAN'];
        foreach ($symbols as $symbol) {
            $head[] = $symbol['symbol'] . ($symbol['uom'] ? ' (' . $symbol['uom'] . ')' : '');
        }
        $r = $this->row($head);
        $this->border("A{$r}:{$lastCol}{$r}");
        $this->bold("A{$r}:{$lastCol}{$r}");
        $this->center("A{$r}:{$lastCol}{$r}");
        $this->fill("A{$r}:{$lastCol}{$r}", self::HEAD_FILL);
        $this->fontColor("A{$r}:{$lastCol}{$r}", 'FFFFFFFF');

        $spec = ['SPEC'];
        foreach ($symbols as $symbol) {
            $spec[] = $symbol['min'] !== null && $symbol['max'] !== null
                ? $this->fmt($symbol['min']) . ' - ' . $this->fmt($symbol['max'])
                : '-';
        }
        $r = $this->row($spec);
        $this->border("A{$r}:{$lastCol}{$r}");
        $this->center("A{$r}:{$lastCol}{$r}");
        $this->bold("A{$r}:A{$r}");

        $sampleCount = count($symbols) ? count($symbols[0]['samples']) : 0;
        for ($i = 0; $i < $sampleCount; $i++) {
            $cells = [$i + 1];
            $outCols = [];
            foreach ($symbols as $s => $symbol) {
                $sample = $symbol['samples'][$i] ?? null;
                // Nilai ditulis sebagai angka supaya masih bisa dihitung di Excel.
                $cells[] = $sample && $sample['value'] !== null && $sample['value'] !== ''
                    ? (float) $sample['value'] : '-';
                if ($sample && $sample['out_of_spec']) {
                    $outCols[] = $this->col(2 + $s);
                }
            }
            $r = $this->row($cells);
            $this->border("A{$r}:{$lastCol}{$r}");
            $this->center("A{$r}:{$lastCol}{$r}");
            foreach ($outCols as $colLetter) {
                $this->fill("{$colLetter}{$r}:{$colLetter}{$r}", self::OUT_FILL);
                $this->bold("{$colLetter}{$r}:{$colLetter}{$r}");
            }
        }

        if (!empty($entry['remark'])) {
            $r = $this->row(['Keterangan : ' . $entry['remark']]);
            $this->merge("A{$r}:{$lastCol}{$r}");
        }

        $this->buildImages($entry, $lastCol);
    }

    /**
     * Baris keterangan "Label : nilai", dua pasang per baris dan masing-masing
     * di-merge melintasi separuh tabel. Kolom simbol cuma selebar 12 karakter,
     * jadi menaruh empat keterangan di empat sel bikin teksnya terpotong.
     */
    private function infoRows(array $info, int $lastColIndex, bool $bold = false): void
    {
        $mid = intdiv($lastColIndex, 2);
        $perRow = $lastColIndex >= 3 && $mid >= 1 ? 2 : 1;
        $lastCol = $this->col($lastColIndex);

        foreach (array_chunk($info, $perRow) as $chunk) {
            $cells = [$chunk[0]];
            if (isset($chunk[1])) {
                $cells = array_pad($cells, $mid, null);
                $cells[] = $chunk[1];
            }
            $r = $this->row($cells);
            if (isset($chunk[1])) {
                $this->merge('A' . $r . ':' . $this->col($mid) . $r);
                $this->merge($this->col($mid + 1) . $r . ':' . $lastCol . $r);
            } else {
                $this->merge("A{$r}:{$lastCol}{$r}");
            }
            if ($bold) {
                $this->bold("A{$r}:{$lastCol}{$r}");
            }
        }
    }

    /**
     * Lampiran gambar ditempel di bawah bloknya, satu gambar per baris supaya
     * tidak pernah saling tindih berapa pun lebar kolomnya. Isinya base64 di
     * DB, jadi ditulis dulu ke berkas sementara — Drawing butuh berkas nyata.
     */
    private function buildImages(array $entry, string $lastCol): void
    {
        $images = array_slice($entry['images'] ?? [], 0, self::MAX_IMAGES);
        if (!$images) {
            return;
        }

        $paths = [];
        foreach ($images as $image) {
            $path = $this->materialize($image);
            if ($path) {
                $paths[] = $path;
            }
        }
        if (!$paths) {
            return;
        }

        $r = $this->row(['Lampiran']);
        $this->bold("A{$r}:A{$r}");

        foreach ($paths as $path) {
            $r = $this->row([]);
            // tinggi baris dalam point (~0,75 × piksel) + sedikit kelonggaran
            $this->rowHeight($r, (int) (self::IMAGE_HEIGHT * 0.75) + 6);
            $this->image('A' . $r, $path, self::IMAGE_HEIGHT);
        }
    }

    private function materialize(array $image): ?string
    {
        $content = $image['content'] ?? null;
        if (!$content) {
            return null;
        }
        $binary = base64_decode($content, true);
        if ($binary === false || $binary === '') {
            return null;
        }

        if (!is_dir($this->tempDir)) {
            @mkdir($this->tempDir, 0775, true);
        }
        $this->sweepTempDir();

        $extension = [
            'image/png' => 'png', 'image/jpeg' => 'jpg',
            'image/gif' => 'gif', 'image/webp' => 'webp',
        ][$image['mime_type'] ?? ''] ?? 'png';

        $path = $this->tempDir . '/fitting_' . uniqid('', true) . '.' . $extension;
        if (file_put_contents($path, $binary) === false) {
            return null;
        }
        $this->tempFiles[] = $path;

        return $path;
    }

    /**
     * Berkas lampiran tidak bisa dihapus di akhir build(): writer baru
     * membacanya setelah response dibentuk. Jadi tiap export menyapu sisa yang
     * umurnya lewat sejam — pola yang sama dengan tempDir mpdf.
     */
    private function sweepTempDir(): void
    {
        static $swept = false;
        if ($swept) {
            return;
        }
        $swept = true;

        foreach (glob($this->tempDir . '/fitting_*') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < time() - 3600) {
                @unlink($file);
            }
        }
    }

    /**
     * Baris tanda tangan: hanya nama, tanpa gambar TTD. Drawing sudah dipakai
     * untuk lampiran, dan menambah gambar di sini bikin tata letak gampang
     * bergeser. Urutan step 3..1 sama dengan report PDF.
     */
    private function buildSignature(): void
    {
        $this->row([]);
        $titles = ['Factory Manager', 'Kabag QC', 'Karu Inspector', 'Inspector'];
        $names = [];
        for ($i = 2; $i >= 0; $i--) {
            $names[] = optional(optional($this->approval[$i] ?? null)->userRelation)->name ?? '';
        }
        $names[] = $this->entries[0]['inspector'] ?? '';

        $rTitle = $this->row($titles);
        $this->bold("A{$rTitle}:D{$rTitle}");
        $this->center("A{$rTitle}:D{$rTitle}");
        $this->row([]);
        $this->row([]);
        $rName = $this->row($names);
        $this->center("A{$rName}:D{$rName}");

        $this->row([]);
        $this->row(['01/QC/12.1999 Rev.00']);
    }
}
