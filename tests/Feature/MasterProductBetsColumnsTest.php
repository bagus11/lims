<?php

namespace Tests\Feature;

use App\Models\Master\MasterProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MasterProductBetsColumnsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_update_product_accepts_bets_spec_fields()
    {
        $user = User::first();
        if (!$user) {
            $this->markTestSkipped('Butuh minimal satu user.');
        }
        $this->actingAs($user);

        // NOT NULL tanpa default di schema lokal (lihat BetsSpecSeederTest) — perlu diisi
        // supaya create() tidak gagal karena constraint yang tidak terkait fitur ini.
        $defaults = [
            'berat_pcs' => '0', 'berat' => '0', 'kode_ts' => 'TS', 'kode_be' => 'BE',
            'marking_2' => '', 'formula' => '', 'min_od' => '0', 'toleransi_od' => '0',
            'marking_od' => '', 'max_od' => '0', 'avg_od' => '0', 'min_wt' => '0',
            'toleransi_wt' => '0', 'marking_wt' => '', 'max_wt' => '0', 'avg_wt' => '0',
            'measure_used' => 'Micrometer',
        ];

        $product = MasterProduct::create(array_merge([
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM',
            'marking' => 'TEST-BETS-EDIT', 'user_id' => $user->id,
        ], $defaults));

        $this->postJson(route('updateProduct'), [
            'id' => $product->id,
            'detail_min_be_d' => '63', 'detail_toleransi_be_d' => '0.3', 'detail_max_be_d' => '63.3',
            'detail_min_ts_l' => '63', 'detail_toleransi_ts_l' => '10', 'detail_max_ts_l' => '73',
        ])->assertOk();

        $product->refresh();
        $this->assertSame('63.3', $product->max_be_d);
        $this->assertSame('73', $product->max_ts_l);
    }

    public function test_reimport_old_format_file_preserves_existing_bets_spec()
    {
        $user = User::first();
        if (!$user) {
            $this->markTestSkipped('Butuh minimal satu user.');
        }
        $this->actingAs($user);

        $defaults = [
            'berat_pcs' => '0', 'berat' => '0', 'kode_ts' => 'TS', 'kode_be' => 'BE',
            'marking_2' => '', 'formula' => '', 'min_od' => '0', 'toleransi_od' => '0',
            'marking_od' => '', 'max_od' => '0', 'avg_od' => '0', 'min_wt' => '0',
            'toleransi_wt' => '0', 'marking_wt' => '', 'max_wt' => '0', 'avg_wt' => '0',
            'measure_used' => 'Micrometer',
        ];

        $product = MasterProduct::create(array_merge([
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM',
            'marking' => 'TEST-BETS-REIMPORT', 'user_id' => $user->id,
            'min_be_d' => '63', 'toleransi_be_d' => '0.3', 'max_be_d' => '63.3',
        ], $defaults));

        // Baris format LAMA: 22 key tanpa kolom bets sama sekali.
        $oldFormatRow = [
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM', 'marking' => 'TEST-BETS-REIMPORT',
            'berat' => '0', 'berat_pcs' => '0', 'kode_ts' => 'TS', 'kode_ts_2' => '',
            'kode_be' => 'BE', 'kode_be_2' => '', 'marking_2' => '', 'formula' => '',
            'min_od' => '0', 'toleransi_od' => '0', 'marking_od' => '', 'avg_od' => '0', 'max_od' => '0',
            'min_wt' => '0', 'toleransi_wt' => '0', 'marking_wt' => '', 'avg_wt' => '0', 'max_wt' => '0',
        ];

        // Baris yang sudah ada diperbarui DI TEMPAT, jadi model() balas null —
        // dulu barisnya dihapus lalu dibuat ulang sehingga id produk berganti
        // dan transaksi yang menunjuknya ikut putus.
        $originalId = $product->id;
        $this->assertNull(
            (new \App\Imports\Master\UploadMasterProduct)->model($oldFormatRow),
            'produk yang sudah ada tidak boleh disisipkan sebagai baris baru'
        );

        $after = MasterProduct::where('marking', 'TEST-BETS-REIMPORT')->get();
        $this->assertCount(1, $after);
        $this->assertSame($originalId, $after->first()->id, 'id produk harus tetap');
        $this->assertSame('63.3', $after->first()->max_be_d);

        // Kasus kedua: heading min_be_d ADA di file tapi selnya dikosongkan
        // user secara eksplisit -> harus jadi null, bukan dipertahankan.
        $explicitEmptyRow = $oldFormatRow;
        $explicitEmptyRow['min_be_d'] = '';

        (new \App\Imports\Master\UploadMasterProduct)->model($explicitEmptyRow);

        $this->assertNull(MasterProduct::where('marking', 'TEST-BETS-REIMPORT')->first()->min_be_d);
    }
}
