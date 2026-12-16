<?php

namespace App\Imports\Master;

use App\Models\Master\LogMasterProduct;
use App\Models\Master\MasterProduct;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
// use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

class UploadMasterProduct implements ToModel, WithHeadingRow, WithCalculatedFormulas
{
    private $betsColumns = [
        'min_be_d', 'toleransi_be_d', 'max_be_d',
        'min_be_exp', 'toleransi_be_exp', 'max_be_exp',
        'min_be_e', 'toleransi_be_e', 'max_be_e',
        'min_ts_d1', 'toleransi_ts_d1', 'max_ts_d1',
        'min_ts_d2', 'toleransi_ts_d2', 'max_ts_d2',
        'min_ts_l', 'toleransi_ts_l', 'max_ts_l',
    ];

    public function model(array $row)
    {
        // Convert all values to uppercase and handle missing keys
        $seri = strtoupper($row['seri'] ?? '');
        $join = strtoupper($row['join'] ?? '');
        $ukuran = strtoupper($row['ukuran'] ?? '');
        $marking = strtoupper($row['marking'] ?? '');
        $berat = strtoupper($row['berat'] ?? '');
        $berat_pcs = strtoupper($row['berat_pcs'] ?? '');
        $kode_ts = strtoupper($row['kode_ts'] ?? '');
        $kode_ts_2 = strtoupper($row['kode_ts_2'] ?? '');
        $kode_be = strtoupper($row['kode_be'] ?? '');
        $kode_be_2 = strtoupper($row['kode_be_2'] ?? '');
        $marking_2 = strtoupper($row['marking_2'] ?? '');
        $formula = strtoupper($row['formula'] ?? '');
        $min_od = strtoupper($row['min_od'] ?? '');
        $toleransi_od = strtoupper($row['toleransi_od'] ?? '');
        $marking_od = strtoupper($row['marking_od'] ?? '');
        $avg_od = strtoupper($row['avg_od'] ?? '');
        $max_od = strtoupper($row['max_od'] ?? '');
        $min_wt = strtoupper($row['min_wt'] ?? '');
        $toleransi_wt = strtoupper($row['toleransi_wt'] ?? '');
        $marking_wt = strtoupper($row['marking_wt'] ?? '');
        $avg_wt = strtoupper($row['avg_wt'] ?? '');
        $max_wt = strtoupper($row['max_wt'] ?? '');

        // Check if a record with the same seri, join, ukuran, marking exists
        $existingProduct = MasterProduct::where([
            'seri' => $seri,
            'join' => $join,
            'ukuran' => $ukuran,
            'marking' => $marking,
        ])->first();

        // File format lama tak punya 18 heading kolom bets sama sekali —
        // tanpa ini re-upload format lama menghapus spec BE/TS hasil seeder
        // karena $row[$col] dianggap kosong lalu ditimpa null. Heading yang
        // memang ADA tapi selnya dikosongkan user tetap jadi null (eksplisit).
        $extra = [];
        foreach ($this->betsColumns as $col) {
            if (!array_key_exists($col, $row)) {
                $extra[$col] = $existingProduct?->{$col};
                continue;
            }
            $extra[$col] = ($row[$col] ?? '') === '' ? null : $row[$col];
        }

        $insert = LogMasterProduct::insert([[
            'seri' => $seri,
            'join' => $join,
            'ukuran' => $ukuran,
            'marking' => $marking,
            'berat_pcs' => $berat_pcs,
            'berat' => $berat,
            'kode_ts' => $kode_ts . ' ' . $kode_ts_2,
            'kode_be' => $kode_be . ' ' . $kode_be_2,
            'marking_2' => $marking_2,
            'formula' => $formula,
            'min_od' => $min_od,
            'toleransi_od' => $toleransi_od,
            'marking_od' => $marking_od,
            'avg_od' => $avg_od,
            'max_od' => $max_od,
            'min_wt' => $min_wt,
            'toleransi_wt' => $toleransi_wt,
            'marking_wt' => $marking_wt,
            'avg_wt' => $avg_wt,
            'max_wt' => $max_wt,
        ] + $extra + [
            'status' => $existingProduct->status ?? 1,
            'user_id' => auth()->user()->id,
            'created_at'=>date('Y-m-d H:i:s')
        ]]);
        $attributes = [
            'seri' => $seri,
            'join' => $join,
            'ukuran' => $ukuran,
            'marking' => $marking,
            'berat_pcs' => $berat_pcs,
            'berat' => $berat,
            'kode_ts' => $kode_ts . ' ' . $kode_ts_2,
            'kode_be' => $kode_be . ' ' . $kode_be_2,
            'marking_2' => $marking_2,
            'formula' => $formula,
            'min_od' => $min_od,
            'toleransi_od' => $toleransi_od,
            'marking_od' => $marking_od,
            'avg_od' => $avg_od,
            'max_od' => $max_od,
            'min_wt' => $min_wt,
            'toleransi_wt' => $toleransi_wt,
            'marking_wt' => $marking_wt,
            'avg_wt' => $avg_wt,
            'max_wt' => $max_wt,
        ] + $extra;

        // Baris yang sudah ada DIPERBARUI di tempat. Dulu barisnya dihapus lalu
        // dibuat ulang, sehingga id produk berganti tiap unggah ulang — itu
        // memutus seluruh transaksi yang menunjuknya, dan pada tabel lab yang
        // ber-FK RESTRICT penghapusannya langsung gagal (500). Status juga
        // sengaja tidak disentuh supaya produk yang sudah dipensiunkan tidak
        // hidup lagi hanya karena ikut terbawa di berkas unggahan.
        if ($existingProduct) {
            $existingProduct->update($attributes + ['updated_at' => date('Y-m-d H:i:s')]);

            return null;
        }

        return new MasterProduct($attributes + [
            'status' => 1,
            'user_id' => auth()->user()->id,
            'created_at'=>date('Y-m-d H:i:s')
        ]);
    }
}
