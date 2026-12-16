<?php

namespace Database\Seeders;

use App\Models\Master\LaboratoryProductMethod;
use App\Models\Master\LaboratoryProductMethodParameter;
use App\Models\Master\LaboratoryTestMethod;
use App\Models\Master\LaboratoryTestParameter;
use App\Models\Master\MasterProduct;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Konfigurasi Master Lab untuk SELURUH produk, diturunkan dari enam berkas
 * standar mutu QC (QC-STD-001/009/015/019/029 + SNI 9324:2024).
 *
 * Dua hal yang membuat seeder ini bisa dijalankan untuk ratusan produk:
 *
 * 1. OD & WT TIDAK diketik per produk. Keduanya memakai
 *    `source_type = PRODUCT_FIELD` sehingga batasnya dibaca langsung dari
 *    master_product (min_od/max_od/min_wt/max_wt) saat transaksi dibuat.
 *    Inilah yang mencegah terulangnya kekeliruan pm1 — produk S-6,3 Ø63
 *    dinilai memakai spesifikasi AW 2" (OD 60) karena diketik tangan.
 *
 * 2. Parameter non-dimensi berlaku per STANDAR, bukan per ukuran. Satu
 *    templat per keluarga produk dipakai ulang untuk semua ukurannya.
 *
 * Idempoten: dijalankan ulang memperbarui baris yang sudah ada, tidak
 * menggandakan. Sengaja TIDAK didaftarkan di DatabaseSeeder — ikut pola
 * FittingMasterSeeder.
 */
class LaboratoryConfigSeeder extends Seeder
{
    /** Parameter yang belum ada di produksi; dibuat kalau kodenya belum terdaftar. */
    private const PARAMETER_BARU = [
        ['code' => 'METHCL', 'name' => 'Methylene Chloride', 'result_type' => 'text', 'default_unit' => null],
        ['code' => 'PLAST', 'name' => 'Plastisizer', 'result_type' => 'text', 'default_unit' => null],
        ['code' => 'PVCPURE', 'name' => 'Kandungan PVC Murni', 'result_type' => 'numeric', 'default_unit' => '%'],
        ['code' => 'PB', 'name' => 'Migrasi Timbal (Pb)', 'result_type' => 'numeric', 'default_unit' => 'mg/l'],
        ['code' => 'CD', 'name' => 'Migrasi Kadmium (Cd)', 'result_type' => 'numeric', 'default_unit' => 'mg/l'],
        ['code' => 'CR6', 'name' => 'Migrasi Kromium Heksavalen (Cr6+)', 'result_type' => 'numeric', 'default_unit' => 'mg/l'],
        ['code' => 'HG', 'name' => 'Migrasi Merkuri (Hg)', 'result_type' => 'numeric', 'default_unit' => 'mg/l'],
    ];

    /** Test method yang belum ada. Kode dipakai sebagai kunci idempoten. */
    private const METHOD_BARU = [
        ['code' => 'SNI-9362-2025', 'name' => 'SNI 9362:2025 (Pipa PE100 Air Minum)',
         'description' => 'Standar kualitas QC/STD/009 — pipa SNI HDPE untuk air minum & limbah.'],
        ['code' => 'JIS-K-6741', 'name' => 'JIS K 6741/6742 (Pipa uPVC VP & VU)',
         'description' => 'Standar kualitas QC/STD/015 — pipa JIS, dimensi K-6742 (VP) & K-6741 (VU).'],
    ];

    /**
     * OD & WT: dibaca dari master produk, bukan angka tetap.
     * measurement_count 8 mengikuti konfigurasi pm1 yang sudah dipakai QC.
     */
    private function dimensi(): array
    {
        return [
            ['code' => 'OD', 'source_type' => 'PRODUCT_FIELD', 'operator' => 'BETWEEN',
             'source_min_field' => 'min_od', 'source_max_field' => 'max_od',
             'unit' => 'mm', 'measurement_count' => 8, 'calculation_type' => 'AVG'],
            ['code' => 'WT', 'source_type' => 'PRODUCT_FIELD', 'operator' => 'BETWEEN',
             'source_min_field' => 'min_wt', 'source_max_field' => 'max_wt',
             'unit' => 'mm', 'measurement_count' => 8, 'calculation_type' => 'AVG'],
        ];
    }

    private function teks(string $code, string $harapan, bool $wajib = true): array
    {
        return ['code' => $code, 'source_type' => 'STATIC', 'expected_value' => $harapan, 'is_required' => $wajib];
    }

    private function minimal(string $code, float $min, string $unit, int $count = 2, bool $wajib = true): array
    {
        return ['code' => $code, 'source_type' => 'STATIC', 'operator' => '>=', 'min_value' => $min,
                'unit' => $unit, 'measurement_count' => $count, 'calculation_type' => 'NONE', 'is_required' => $wajib];
    }

    private function maksimal(string $code, float $max, string $unit, int $count = 1, bool $wajib = true): array
    {
        return ['code' => $code, 'source_type' => 'STATIC', 'operator' => '<=', 'max_value' => $max,
                'unit' => $unit, 'measurement_count' => $count, 'calculation_type' => 'NONE', 'is_required' => $wajib];
    }

    private function rentang(string $code, float $min, float $max, string $unit, int $count = 1, bool $wajib = true): array
    {
        return ['code' => $code, 'source_type' => 'STATIC', 'operator' => 'BETWEEN',
                'min_value' => $min, 'max_value' => $max, 'unit' => $unit,
                'measurement_count' => $count, 'calculation_type' => 'AVG', 'is_required' => $wajib];
    }

    /**
     * Templat parameter per keluarga produk. Nilainya diambil langsung dari
     * berkas standar mutu QC yang bersangkutan.
     *
     * TIDAK DIMASUKKAN dan masih menunggu keputusan QC:
     *  - MFR "maks ±20% dari material" — relatif terhadap material, tidak bisa
     *    dinyatakan sebagai batas tetap di model spek yang ada;
     *  - Hidrostatik yang punya 2–3 varian "pilih salah satu" — satu parameter
     *    BURST hanya bisa dipasang sekali per method, jadi kondisinya ditulis
     *    sebagai hasil teks, bukan dipecah jadi beberapa parameter.
     */
    private function templat(): array
    {
        $upvcSni = array_merge($this->dimensi(), [
            $this->teks('APP', 'Good'),
            $this->rentang('DENS', 1.35, 1.46, 'g/cm3', 20),
            $this->minimal('PVCPURE', 92.5, '%', 1),
            $this->teks('PLAST', 'Tidak terdeteksi'),
            $this->teks('IMPACT', 'No Crack'),
            $this->teks('BURST', 'Good'),
            $this->minimal('NEEDLE', 80, 'C', 1),
            $this->maksimal('REV', 5, '%'),
            $this->teks('METHCL', 'Tidak delaminasi'),
            $this->maksimal('PB', 1.0, 'mg/l', 1, false),
            $this->maksimal('CD', 1.0, 'mg/l', 1, false),
            $this->maksimal('CR6', 1.0, 'mg/l', 1, false),
            $this->maksimal('HG', 1.0, 'mg/l', 1, false),
        ]);

        $upvcPralon = array_merge($this->dimensi(), [
            $this->teks('APP', 'Good'),
            $this->minimal('TENS', 450, 'kg/cm2'),
            $this->teks('BURST', 'Good'),
            $this->teks('FLAT', 'No Crack'),
            $this->minimal('ELONG', 80, '%'),
            $this->teks('METHCL', 'Tidak delaminasi'),
        ]);

        $jis = array_merge($this->dimensi(), [
            $this->teks('APP', 'Good'),
            $this->minimal('TENS', 480, 'kg/cm2'),
            $this->teks('BURST', 'Good'),
            $this->teks('FLAT', 'No Crack'),
            $this->minimal('ELONG', 80, '%'),
            $this->teks('METHCL', 'Tidak delaminasi'),
        ]);

        $peAir = array_merge($this->dimensi(), [
            $this->teks('APP', 'Good'),
            $this->teks('BURST', 'Good'),
            $this->minimal('ELONG', 350, '%'),
            $this->maksimal('REV', 3, '%'),
        ]);

        $peGas = array_merge($this->dimensi(), [
            $this->teks('APP', 'Good'),
            $this->minimal('TENS', 200, 'kg/cm2'),
            $this->teks('BURST', 'Good'),
            $this->minimal('ELONG', 350, '%'),
            $this->maksimal('REV', 3, '%'),
        ]);

        return [
            'upvc_sni' => ['method' => 'SNI 9324:2024', 'params' => $upvcSni],
            'upvc_pralon' => ['method' => 'SNI-06-0084-2002', 'params' => $upvcPralon],
            'jis' => ['method' => 'JIS-K-6741', 'params' => $jis],
            'pe_air' => ['method' => 'SNI-9362-2025', 'params' => $peAir],
            'pe_gas' => ['method' => 'SNI 8884', 'params' => $peGas],
        ];
    }

    /** Keluarga produk ditentukan dari kolom `seri`. */
    private function keluarga(string $seri): ?string
    {
        if (str_starts_with($seri, 'PE100 GAS')) return 'pe_gas';
        if (str_starts_with($seri, 'PE100')) return 'pe_air';
        if ($seri === 'VP' || $seri === 'VU') return 'jis';
        if (str_ends_with($seri, ' SNI')) return 'upvc_sni';   // AW SNI / D SNI
        if (preg_match('/^S-/', $seri)) return 'upvc_sni';      // S-6,3 … S-25
        if (in_array($seri, ['AW', 'D', 'C'], true)) return 'upvc_pralon';

        return null;
    }

    public function run(): void
    {
        // LAB_SEED_DRY_RUN=1 menahan penulisan 639 konfigurasi produk, TAPI
        // parameter & method yang kurang tetap dibuat — keduanya cuma 9 baris,
        // idempoten, dan dibutuhkan supaya pemetaan keluarga bisa dihitung.
        $kering = (bool) env('LAB_SEED_DRY_RUN', false);

        $userId = DB::table('users')->min('id');

        foreach (self::PARAMETER_BARU as $p) {
            LaboratoryTestParameter::firstOrCreate(
                ['code' => $p['code']],
                $p + ['status' => 1, 'user_id' => $userId]
            );
        }
        foreach (self::METHOD_BARU as $m) {
            LaboratoryTestMethod::firstOrCreate(
                ['code' => $m['code']],
                $m + ['status' => 1, 'user_id' => $userId]
            );
        }

        $parameterId = LaboratoryTestParameter::pluck('id', 'code');
        $methodId = LaboratoryTestMethod::pluck('id', 'code');
        $templat = $this->templat();

        $rekap = [];
        $dipakai = 0;
        $dilewati = [];

        foreach (MasterProduct::where('status', 1)->get() as $product) {
            $keluarga = $this->keluarga((string) $product->seri);
            if ($keluarga === null) {
                $dilewati[$product->seri] = ($dilewati[$product->seri] ?? 0) + 1;
                continue;
            }

            $kodeMethod = $templat[$keluarga]['method'];
            if (!isset($methodId[$kodeMethod])) {
                $dilewati['method ' . $kodeMethod . ' tidak ada'] = 1;
                continue;
            }

            $rekap[$keluarga] = ($rekap[$keluarga] ?? 0) + 1;
            $dipakai++;
            if ($kering) {
                continue;
            }

            $pm = LaboratoryProductMethod::firstOrCreate(
                ['product_id' => $product->id, 'test_method_id' => $methodId[$kodeMethod]],
                ['status' => 1, 'user_id' => $userId]
            );

            $urutan = 1;
            foreach ($templat[$keluarga]['params'] as $config) {
                $kode = $config['code'];
                if (!isset($parameterId[$kode])) {
                    continue;
                }
                unset($config['code']);

                LaboratoryProductMethodParameter::updateOrCreate(
                    ['product_method_id' => $pm->id, 'test_parameter_id' => $parameterId[$kode]],
                    $config + [
                        'sequence' => $urutan++,
                        'is_required' => $config['is_required'] ?? true,
                        'status' => 1,
                        'user_id' => $userId,
                    ]
                );
            }
        }

        $this->command?->info(($kering ? '[DRY RUN] ' : '') . "Produk terkonfigurasi: {$dipakai}");
        foreach ($rekap as $k => $n) {
            $this->command?->info(sprintf('  %-14s %4d produk × %d parameter', $k, $n, count($templat[$k]['params'])));
        }
        foreach ($dilewati as $k => $n) {
            $this->command?->warn("  DILEWATI {$k}: {$n}");
        }
    }
}
