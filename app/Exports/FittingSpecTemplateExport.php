<?php

namespace App\Exports;

use App\Models\Master\MasterFitting;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Template import spesifikasi: seluruh kombinasi jenis x ukuran x simbol yang
 * ada di master, dengan min/toleransi/max KOSONG. QC tinggal mengetik angka.
 */
class FittingSpecTemplateExport implements FromArray, WithHeadings, WithTitle
{
    public static function formatHeadings(): array
    {
        return ['jenis', 'ukuran', 'simbol', 'min', 'toleransi', 'max'];
    }

    public static function formatRows(): array
    {
        $rows = [];
        $fittings = MasterFitting::with([
            'symbolsRelation' => function ($query) {
                $query->where('status', 1)->orderBy('order');
            },
            'sizesRelation' => function ($query) {
                $query->where('status', 1)->orderByRaw('CAST(size AS UNSIGNED) ASC, size ASC');
            },
        ])->where('status', 1)->orderBy('name')->get();

        foreach ($fittings as $fitting) {
            foreach ($fitting->sizesRelation as $size) {
                foreach ($fitting->symbolsRelation as $symbol) {
                    $rows[] = [$fitting->name, $size->size, $symbol->symbol, '', '', ''];
                }
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return self::formatHeadings();
    }

    public function array(): array
    {
        return self::formatRows();
    }

    public function title(): string
    {
        return 'Spesifikasi Fitting';
    }
}
