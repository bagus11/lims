<?php

namespace Database\Seeders;

use App\Models\Master\MasterProduct;
use Illuminate\Database\Seeder;

/**
 * Isi spec Bell End / TS End dari sheet PERUMUSAN QC (bets_spec.json).
 * Match: seri (uppercase, trim) == jenis, dan angka pertama di ukuran ==
 * diameter. Baris tanpa pasangan di master DIBIARKAN (dilaporkan, tidak
 * membuat produk baru). Idempoten: update menimpa nilai lama.
 */
class BetsSpecSeeder extends Seeder
{
    public function run()
    {
        $rows = json_decode(file_get_contents(database_path('seeders/data/bets_spec.json')), true);

        $products = MasterProduct::all();
        $matched = 0;
        $unmatchedJenis = [];

        foreach ($rows as $row) {
            $targets = $products->filter(function ($p) use ($row) {
                if (strtoupper(trim((string) $p->seri)) !== strtoupper(trim($row['jenis']))) {
                    return false;
                }
                if (!preg_match('/[\d.,]+/', (string) $p->ukuran, $m)) {
                    return false;
                }

                return (float) str_replace(',', '.', $m[0]) === (float) $row['diameter'];
            });

            if ($targets->isEmpty()) {
                $unmatchedJenis[$row['jenis']][] = $row['diameter'];
                continue;
            }

            $update = [];
            foreach (['be_d', 'be_exp', 'be_e', 'ts_d1', 'ts_d2', 'ts_l'] as $param) {
                $spec = $row[$param];
                $update['min_' . $param] = $spec['min'] ?? null;
                $update['toleransi_' . $param] = $spec['toleransi'] ?? null;
                $update['max_' . $param] = $spec['max'] ?? null;
            }

            foreach ($targets as $product) {
                $product->update($update);
                $matched++;
            }
        }

        $this->command?->info("BE/TS spec: {$matched} baris master_product terisi.");
        foreach ($unmatchedJenis as $jenis => $diameters) {
            $this->command?->warn("Tidak ketemu di master: {$jenis} Ø " . implode(', ', $diameters));
        }
    }
}
