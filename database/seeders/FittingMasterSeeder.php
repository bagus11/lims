<?php

namespace Database\Seeders;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use Illuminate\Database\Seeder;

/**
 * Isi struktur master fitting (jenis, simbol, ukuran) dari lembar QC
 * FITTING 2026.xlsx yang sudah diekstrak ke fitting_master.json, lalu
 * siapkan baris spesifikasi KOSONG untuk tiap ukuran x simbol — angkanya
 * diisi QC lewat menu master atau import.
 *
 * Idempoten: dijalankan berulang tidak menduplikasi dan TIDAK menimpa
 * nilai spesifikasi yang sudah diisi.
 */
class FittingMasterSeeder extends Seeder
{
    public function run()
    {
        $rows = json_decode(file_get_contents(database_path('seeders/data/fitting_master.json')), true);
        $userId = 1;
        $processed = 0;
        $specRows = 0;

        foreach ($rows as $row) {
            $fitting = MasterFitting::firstOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'measurement_count' => 5,
                    'status' => 1,
                    'user_id' => $userId,
                ]
            );

            $symbols = [];
            foreach ($row['symbols'] as $symbol) {
                $symbols[] = MasterFittingSymbol::firstOrCreate(
                    ['fitting_id' => $fitting->id, 'symbol' => $symbol['symbol']],
                    ['order' => $symbol['order'], 'uom' => 'mm', 'status' => 1, 'user_id' => $userId]
                );
            }

            foreach ($row['sizes'] as $sizevalue) {
                $size = MasterFittingSize::firstOrCreate(
                    ['fitting_id' => $fitting->id, 'size' => (string) $sizevalue],
                    ['status' => 1, 'user_id' => $userId]
                );

                foreach ($symbols as $symbol) {
                    MasterFittingSpec::firstOrCreate(
                        ['size_id' => $size->id, 'symbol_id' => $symbol->id],
                        ['min' => null, 'toleransi' => null, 'max' => null, 'user_id' => $userId]
                    );
                    $specRows++;
                }
            }

            $processed++;
        }

        if ($this->command) {
            $this->command->info('Master fitting: ' . $processed . ' jenis diproses, ' . $specRows . ' baris spesifikasi disiapkan.');
        }
    }
}
