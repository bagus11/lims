<?php

namespace App\Services;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Membaca file import spesifikasi fitting (format panjang: satu baris per
 * simbol) menjadi baris terstruktur + daftar masalah. TIDAK menulis apa pun —
 * dipakai bersama oleh pratinjau dan proses impor sebenarnya, supaya yang
 * ditampilkan di pratinjau persis yang akan dikerjakan.
 */
class FittingSpecImportParser
{
    public function parse(UploadedFile $file): array
    {
        // Berkas unggahan tersimpan di path sementara tanpa ekstensi, sehingga
        // maatwebsite tidak bisa menebak jenis pembacanya. Jenisnya ditentukan
        // dari ekstensi asli yang dikirim browser.
        $sheets = Excel::toArray([], $file, null, $this->readerTypeOf($file));
        $sheet = $sheets[0] ?? [];

        $rows = [];
        $issues = [];

        $fittings = MasterFitting::get()->keyBy(function ($fitting) {
            return mb_strtoupper(trim($fitting->name));
        });
        $symbols = MasterFittingSymbol::get()->groupBy('fitting_id');
        $sizes = MasterFittingSize::get()->groupBy('fitting_id');

        foreach ($sheet as $index => $raw) {
            $line = $index + 1;
            $cells = array_map(function ($cell) {
                return trim((string) $cell);
            }, array_values($raw));

            if ($line === 1) {
                continue; // baris judul
            }
            if (count(array_filter($cells, function ($cell) { return $cell !== ''; })) === 0) {
                continue; // baris kosong
            }

            $padded = array_pad($cells, 6, '');
            $jenis = $padded[0];
            $ukuran = $padded[1];
            $simbol = $padded[2];
            $min = $padded[3];
            $toleransi = $padded[4];
            $max = $padded[5];

            $fitting = $fittings->get(mb_strtoupper($jenis));
            if (!$fitting) {
                $issues[] = ['line' => $line, 'message' => 'Jenis "' . $jenis . '" tidak ada di master.'];
                continue;
            }

            $size = ($sizes->get($fitting->id) ?: collect())
                ->first(function ($candidate) use ($ukuran) {
                    return mb_strtoupper($candidate->size) === mb_strtoupper($ukuran);
                });
            if (!$size) {
                $issues[] = ['line' => $line, 'message' => $jenis . ': ukuran "' . $ukuran . '" tidak ada di master.'];
                continue;
            }

            // simbol dicocokkan PERSIS huruf besar-kecilnya: di lembar QC
            // D (diameter luar) dan d (diameter dalam) dimensi berbeda
            $symbol = ($symbols->get($fitting->id) ?: collect())
                ->first(function ($candidate) use ($simbol) {
                    return $candidate->symbol === $simbol;
                });
            if (!$symbol) {
                $issues[] = ['line' => $line, 'message' => $jenis . ': simbol "' . $simbol . '" tidak ada di master.'];
                continue;
            }

            try {
                $values = [
                    'min' => FittingMasterWriter::normalizeDecimal($min, 'min'),
                    'toleransi' => FittingMasterWriter::normalizeDecimal($toleransi, 'toleransi'),
                    'max' => FittingMasterWriter::normalizeDecimal($max, 'max'),
                ];
            } catch (ValidationException $exception) {
                $issues[] = [
                    'line' => $line,
                    'message' => $jenis . ' ' . $ukuran . ' ' . $simbol . ': ' . implode(' ', Arr::flatten($exception->errors())),
                ];
                continue;
            }

            if ($values['min'] !== null && $values['max'] !== null && (float) $values['min'] > (float) $values['max']) {
                $issues[] = [
                    'line' => $line,
                    'message' => $jenis . ' ' . $ukuran . ' ' . $simbol . ': Min lebih besar dari Max.',
                ];
                continue;
            }

            $existing = MasterFittingSpec::where('size_id', $size->id)
                ->where('symbol_id', $symbol->id)->first();

            $rows[] = [
                'line' => $line,
                'fitting_id' => $fitting->id,
                'size_id' => $size->id,
                'symbol_id' => $symbol->id,
                'label' => $fitting->name . ' > ' . $size->size . ' > ' . $symbol->symbol,
                'min' => $values['min'],
                'toleransi' => $values['toleransi'],
                'max' => $values['max'],
                'changed' => !$existing || $this->differs($existing, $values),
            ];
        }

        return ['rows' => $rows, 'issues' => $issues];
    }

    private function readerTypeOf(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());

        if ($extension === 'csv' || $extension === 'txt') {
            return ExcelFormat::CSV;
        }
        if ($extension === 'xls') {
            return ExcelFormat::XLS;
        }

        return ExcelFormat::XLSX;
    }

    private function differs($existing, array $values): bool
    {
        foreach (['min', 'toleransi', 'max'] as $field) {
            $old = $existing->{$field};
            $new = $values[$field];

            if ($old === null xor $new === null) {
                return true;
            }
            if ($old !== null && $new !== null && (float) $old !== (float) $new) {
                return true;
            }
        }

        return false;
    }
}
