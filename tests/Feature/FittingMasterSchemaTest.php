<?php

namespace Tests\Feature;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FittingMasterSchemaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_fitting_tree_can_be_created_and_traversed()
    {
        $fitting = MasterFitting::create([
            'code' => 'TS-SOCKET-TEST', 'name' => 'TS SOCKET TEST',
            'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);
        $symbol = MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'D', 'order' => 1,
            'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);
        $size = MasterFittingSize::create([
            'fitting_id' => $fitting->id, 'size' => '63', 'status' => 1, 'user_id' => 1,
        ]);
        $spec = MasterFittingSpec::create([
            'size_id' => $size->id, 'symbol_id' => $symbol->id,
            'min' => '63.0000', 'toleransi' => '0.3000', 'max' => '63.3000', 'user_id' => 1,
        ]);

        $this->assertSame(1, $fitting->symbolsRelation()->count());
        $this->assertSame(1, $fitting->sizesRelation()->count());
        $this->assertSame('D', $spec->symbolRelation->symbol);
        $this->assertSame('63', $spec->sizeRelation->size);
        $this->assertSame(5, $fitting->fresh()->measurement_count);
    }

    /**
     * Di lembar QC huruf besar dan kecil adalah dimensi BERBEDA: D diameter
     * luar vs d diameter dalam, T tebal badan vs t tebal socket. Collation
     * default MySQL menyamakan keduanya di indeks unik sehingga simbol kedua
     * hilang diam-diam — kolom simbol karena itu dibuat case-sensitive.
     */
    public function test_uppercase_and_lowercase_symbols_are_different_dimensions()
    {
        $fitting = MasterFitting::create([
            'code' => 'CASE-TEST', 'name' => 'CASE TEST',
            'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);

        MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'T', 'order' => 1,
            'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);
        MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 't', 'order' => 2,
            'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);

        $this->assertSame(
            ['T', 't'],
            $fitting->symbolsRelation()->orderBy('order')->pluck('symbol')->all()
        );
    }

    public function test_symbol_and_size_are_unique_per_fitting()
    {
        $fitting = MasterFitting::create([
            'code' => 'DUP-TEST', 'name' => 'DUP TEST',
            'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);
        MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'D', 'order' => 1,
            'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'D', 'order' => 2,
            'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);
    }
}
