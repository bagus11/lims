<?php

namespace App\Exports\Transaction\Inspection;

use App\Helper\BetsSpec;

/**
 * Rekap bulanan Bell End / TS End meniru sheet RESUME QC: satu baris per
 * entry; kolom BELL END dan TS END berdampingan, baris hanya mengisi grup
 * sesuai type-nya. Actual = rata-rata titik terisi per baris ukur.
 *
 * Kolom: 5 identitas (A..E) + 9 BE (F..N) + 9 TS (O..W) + Keterangan (X) +
 * Inspector (Y) = 25 kolom, A..Y.
 */
class InspectionGoodsBetsResumeExport extends NativeReportExport
{
    private $entries;
    private $monthLabel;

    public function __construct($entries, string $monthLabel)
    {
        $this->entries = $entries;
        $this->monthLabel = $monthLabel;
    }

    public function title(): string { return 'RESUME BE-TS ' . $this->monthLabel; }

    private function avg($entry, array $fields): string
    {
        $values = [];
        foreach ($fields as $f) {
            if ($entry->{$f} !== null && $entry->{$f} !== '') {
                $values[] = (float) $entry->{$f};
            }
        }

        return $values ? (string) round(array_sum($values) / count($values), 2) : '';
    }

    private function spec($entry, string $param): string
    {
        return $entry->{$param . '_min'} !== null
            ? $entry->{$param . '_min'} . ' - ' . $entry->{$param . '_max'} : '';
    }

    protected function build(): void
    {
        $r = $this->row(['RESUME BELL END / TS END — ' . $this->monthLabel]);
        $this->merge("A{$r}:Y{$r}"); $this->bold("A{$r}:A{$r}"); $this->center("A{$r}:A{$r}");
        $this->row([]);

        $r = $this->row(['', '', '', '', '', 'BELL END', '', '', '', '', '', '', '', '', 'TS END']);
        $this->merge("F{$r}:N{$r}"); $this->merge("O{$r}:W{$r}");
        $this->bold("A{$r}:Y{$r}"); $this->center("A{$r}:Y{$r}"); $this->fill("F{$r}:W{$r}");
        $head = $this->row([
            'No', 'No Laporan', 'Tanggal', 'Shift', 'Size / Machine',
            'D Spec', 'D Act 1', 'D Act 2', 'EXP Spec', 'EXP Act 1', 'EXP Act 2', 'E Spec', 'E Act', 'Length',
            'd1 Spec', 'd1 Act 1', 'd1 Act 2', 'd2 Spec', 'd2 Act 1', 'd2 Act 2', 'L Spec', 'L Act', 'Length', 'Keterangan',
            'Inspector',
        ]);
        $this->bold("A{$head}:Y{$head}"); $this->center("A{$head}:Y{$head}"); $this->fill("A{$head}:Y{$head}");

        $no = 1;
        foreach ($this->entries as $entry) {
            $isBe = (int) $entry->type === BetsSpec::TYPE_BE;
            $size = trim(($entry->productRelation->seri ?? '') . ' Ø ' . ($entry->productRelation->ukuran ?? ''))
                . ' / ' . ($entry->machineRelation->no_machine ?? '');
            $be = $isBe ? [
                $this->spec($entry, 'p1'), $this->avg($entry, ['p1_r1_1', 'p1_r1_2', 'p1_r1_3']), $this->avg($entry, ['p1_r2_1', 'p1_r2_2', 'p1_r2_3']),
                $this->spec($entry, 'p2'), $this->avg($entry, ['p2_r1_1', 'p2_r1_2', 'p2_r1_3']), $this->avg($entry, ['p2_r2_1', 'p2_r2_2', 'p2_r2_3']),
                $this->spec($entry, 'p3'), $this->avg($entry, ['p3_1', 'p3_2', 'p3_3']), $entry->length_of_pipe,
            ] : ['', '', '', '', '', '', '', '', ''];
            $ts = !$isBe ? [
                $this->spec($entry, 'p1'), $this->avg($entry, ['p1_r1_1', 'p1_r1_2', 'p1_r1_3']), $this->avg($entry, ['p1_r2_1', 'p1_r2_2', 'p1_r2_3']),
                $this->spec($entry, 'p2'), $this->avg($entry, ['p2_r1_1', 'p2_r1_2', 'p2_r1_3']), $this->avg($entry, ['p2_r2_1', 'p2_r2_2', 'p2_r2_3']),
                $this->spec($entry, 'p3'), $this->avg($entry, ['p3_1', 'p3_2', 'p3_3']), $entry->length_of_pipe,
            ] : ['', '', '', '', '', '', '', '', ''];

            $r = $this->row(array_merge(
                [$no++, $entry->inspection_detail, \Carbon\Carbon::parse($entry->created_at)->format('d/m/Y'), $entry->shift, $size],
                $be, $ts,
                [$entry->remark, $entry->inspectorRelation->name ?? ''],
            ));
            $this->border("A{$r}:Y{$r}");
        }

        $this->colWidth('B', 16); $this->colWidth('E', 28); $this->colWidth('X', 24); $this->colWidth('Y', 18);
    }
}
