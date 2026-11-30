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
}
