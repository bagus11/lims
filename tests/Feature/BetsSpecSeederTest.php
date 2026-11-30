<?php

namespace Tests\Feature;

use App\Models\Master\MasterProduct;
use Database\Seeders\BetsSpecSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Seeder spec BE/TS: match baris PERUMUSAN ke master_product via seri+ukuran
 * (seri case-insensitive, ukuran diambil angka pertamanya).
 */
class BetsSpecSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeder_fills_matching_products_and_skips_others()
    {
        $defaults = [
            'berat_pcs' => '0', 'berat' => '0', 'kode_ts' => 'TS', 'kode_be' => 'BE',
            'marking_2' => '', 'formula' => '', 'min_od' => '0', 'toleransi_od' => '0',
            'marking_od' => '', 'max_od' => '0', 'avg_od' => '0', 'min_wt' => '0',
            'toleransi_wt' => '0', 'marking_wt' => '', 'max_wt' => '0', 'avg_wt' => '0',
            'measure_used' => 'Micrometer',
        ];

        $match = MasterProduct::create(array_merge([
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM',
            'marking' => 'TEST-BETS-MATCH', 'user_id' => 1,
        ], $defaults));
        $noMatch = MasterProduct::create(array_merge([
            'seri' => 'SERI-TIDAK-ADA', 'join' => 'TEST', 'ukuran' => '63 MM',
            'marking' => 'TEST-BETS-NOMATCH', 'user_id' => 1,
        ], $defaults));

        (new BetsSpecSeeder)->run();

        $match->refresh();
        $noMatch->refresh();
        // dari bets_spec.json baris S-6,3 Ø63: be_d 63..63.3, ts_l 63..73
        $this->assertSame('63', (string) (float) $match->min_be_d);
        $this->assertSame('63.3', (string) (float) $match->max_be_d);
        $this->assertSame('73', (string) (float) $match->max_ts_l);
        $this->assertNull($noMatch->min_be_d);
    }
}
