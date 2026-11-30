<?php

namespace App\Exports\Transaction\Inspection;

use App\Helper\BetsSpec;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

/**
 * Excel per-shift Bell End / TS End meniru lembar "SHIFT" pada form QC
 * (05/QC/12-2004.Rev-02): blok BELL END di atas, TS END di bawah, kolom per
 * entry (produk + mesin, tiap entry = 3 kolom titik ukur), baris SPEC lalu
 * baris hasil ukur, LENGTH, remark, dan baris tanda tangan. BUKAN format rekap
 * bulanan (RESUME).
 */
class InspectionGoodsBetsSheetExport extends NativeReportExport
{
    private $be;
    private $ts;
    private $detail;
    private $headers;
    private $approval;
    private $setApproval;

    private const OUT_FILL = 'FFF8D7DA'; // merah muda untuk hasil di luar spec

    public function __construct($be, $ts, $detail, $headers, $approval, $setApproval)
    {
        $this->be = $be;
        $this->ts = $ts;
        $this->detail = $detail;
        $this->headers = $headers;
        $this->approval = $approval;
        $this->setApproval = $setApproval;
    }

    public function title(): string
    {
        return 'BE-TS ' . str_replace('/', '-', $this->detail->detail_inspection_code);
    }

    private function col(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }

    /** Kolom pertama (1-based) untuk entry ke-$e: 2, 5, 8, ... (A = label). */
    private function entryFirstCol(int $e): int
    {
        return 2 + $e * 3;
    }

    protected function build(): void
    {
        $maxEntries = max(count($this->be), count($this->ts), 1);
        $lastCol = $this->col(1 + $maxEntries * 3);

        // Judul
        $r = $this->row(['BELL END / TS END INSPECTION SHEET']);
        $this->merge("A{$r}:{$lastCol}{$r}");
        $this->bold("A{$r}:A{$r}");
        $this->center("A{$r}:A{$r}");
        $this->fontSize("A{$r}:A{$r}", 13);

        $r = $this->row([
            'Date : ' . \Carbon\Carbon::parse($this->detail->created_at)->format('d F Y'),
            null, null,
            'Shift : ' . $this->detail->shift,
            null, null,
            'No : ' . $this->detail->detail_inspection_code,
        ]);
        $this->bold("A{$r}:{$lastCol}{$r}");
        $this->row([]);

        foreach ([['BELL END', $this->be], ['TS END', $this->ts]] as [$blockTitle, $entries]) {
            if (count($entries) === 0) {
                continue;
            }
            $this->buildBlock($blockTitle, $entries->values());
            $this->row([]);
        }

        $this->buildSignature($maxEntries);

        // Lebar kolom
        $this->colWidth('A', 22);
        for ($e = 0; $e < $maxEntries; $e++) {
            for ($i = 0; $i < 3; $i++) {
                $this->colWidth($this->col($this->entryFirstCol($e) + $i), 9);
            }
        }
    }

    private function buildBlock(string $blockTitle, $entries): void
    {
        $count = count($entries);
        $lastCol = $this->col(1 + $count * 3);

        // Judul blok
        $r = $this->row([$blockTitle]);
        $this->bold("A{$r}:A{$r}");
        $this->fontSize("A{$r}:A{$r}", 11);

        // SIZE PIPE
        $this->spanRow($blockTitle . ' SIZE PIPE', $entries, function ($entry) {
            return trim(($entry->productRelation->seri ?? '') . ' Ø ' . ($entry->productRelation->ukuran ?? ''));
        }, true);

        // NO MACHINE
        $this->spanRow('NO MACHINE', $entries, function ($entry) {
            return $entry->machineRelation->no_machine ?? '';
        });

        // Parameter (D/EXP/E atau d.1/d.2/L)
        $labels = BetsSpec::paramLabels((int) $entries[0]->type);
        foreach ($labels as $param => $label) {
            // Baris SPEC
            $this->spanRow($label, $entries, function ($entry) use ($param) {
                return $entry->{$param . '_min'} !== null
                    ? 'SPEC: ' . $entry->{$param . '_min'} . ' - ' . $entry->{$param . '_max'}
                    : 'SPEC: -';
            });

            // Baris nilai: p1/p2 = 1 & 2 (mm), p3 = (mm)
            $rowDefs = $param === 'p3' ? [['', '(mm)']] : [['_r1_', '1 (mm)'], ['_r2_', '2 (mm)']];
            foreach ($rowDefs as [$suffix, $rowLabel]) {
                $this->pointRow($rowLabel, $entries, $param, $suffix);
            }
        }

        // LENGTH OF PIPE
        $this->spanRow('LENGTH OF PIPE (meter)', $entries, function ($entry) {
            return $entry->length_of_pipe ?? '-';
        });

        // Remark per mesin
        foreach ($entries as $entry) {
            if ($entry->remark) {
                $this->row(['Remark ' . ($entry->machineRelation->no_machine ?? '') . ' : ' . $entry->remark]);
            }
        }
    }

    /** Baris dengan satu nilai per entry yang di-merge melintasi 3 kolomnya. */
    private function spanRow(string $label, $entries, callable $valueFn, bool $wrap = false): void
    {
        $cells = [$label];
        foreach ($entries as $entry) {
            $cells[] = $valueFn($entry);
            $cells[] = null;
            $cells[] = null;
        }
        $r = $this->row($cells);
        $lastCol = $this->col(1 + count($entries) * 3);
        $this->border("A{$r}:{$lastCol}{$r}");
        $this->bold("A{$r}:A{$r}");
        foreach ($entries as $e => $entry) {
            $first = $this->col($this->entryFirstCol($e));
            $last = $this->col($this->entryFirstCol($e) + 2);
            $this->merge("{$first}{$r}:{$last}{$r}");
            $this->center("{$first}{$r}:{$last}{$r}");
            if ($wrap) {
                $this->wrap("{$first}{$r}:{$last}{$r}");
            }
        }
    }

    /** Baris 3 titik ukur per entry; sel di luar spec diberi latar merah muda. */
    private function pointRow(string $label, $entries, string $param, string $suffix): void
    {
        $cells = [$label];
        $outCells = [];
        foreach ($entries as $e => $entry) {
            for ($i = 1; $i <= 3; $i++) {
                $field = $param === 'p3' ? 'p3_' . $i : $param . $suffix . $i;
                $value = $entry->{$field};
                $cells[] = $value ?? '-';
                if (BetsSpec::isOutOfSpec($entry->{$param . '_min'}, $entry->{$param . '_max'}, $value)) {
                    $outCells[] = $this->col($this->entryFirstCol($e) + ($i - 1));
                }
            }
        }
        $r = $this->row($cells);
        $lastCol = $this->col(1 + count($entries) * 3);
        $this->border("A{$r}:{$lastCol}{$r}");
        $this->center("B{$r}:{$lastCol}{$r}");
        foreach ($outCells as $colLetter) {
            $this->fill("{$colLetter}{$r}:{$colLetter}{$r}", self::OUT_FILL);
        }
    }

    private function buildSignature(int $maxEntries): void
    {
        $this->row([]);
        $titles = ['Factory Manager', 'Kabag QC', 'Karu Inspector', 'Inspector'];
        $names = [];
        // approval (step 3..1) sesuai urutan report PDF
        for ($i = 3 - 1; $i >= 0; $i--) {
            $names[] = optional(optional($this->approval[$i] ?? null)->userRelation)->name ?? '';
        }
        $firstEntry = $this->be->first() ?? $this->ts->first();
        $names[] = $firstEntry && $firstEntry->inspectorRelation ? $firstEntry->inspectorRelation->name : '';

        $rTitle = $this->row($titles);
        $this->bold("A{$rTitle}:D{$rTitle}");
        $this->center("A{$rTitle}:D{$rTitle}");
        $this->row([]);
        $this->row([]);
        $rName = $this->row($names);
        $this->center("A{$rName}:D{$rName}");
    }
}
