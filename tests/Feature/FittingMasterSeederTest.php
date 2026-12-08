<?php

namespace Tests\Feature;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingSpec;
use Database\Seeders\FittingMasterSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FittingMasterSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeder_fills_structure_and_blank_specs()
    {
        (new FittingMasterSeeder)->run();

        $socket = MasterFitting::where('name', 'TS SOCKET')->firstOrFail();
        $this->assertSame(5, $socket->measurement_count);
        $this->assertSame(1, $socket->status);
        $this->assertSame(
            ['D', 'L', 'Z', 't'],
            $socket->symbolsRelation()->orderBy('order')->pluck('symbol')->all()
        );

        // baris spec yang dibuat seeder harus KOSONG. Dicek dengan menghapus
        // dulu baris untuk ukuran ini, karena database bisa sudah berisi nilai
        // yang diisi lewat halaman master.
        $size = $socket->sizesRelation()->where('size', '63')->firstOrFail();
        MasterFittingSpec::where('size_id', $size->id)->delete();

        (new FittingMasterSeeder)->run();

        $specs = MasterFittingSpec::where('size_id', $size->id)->get();
        $this->assertCount(4, $specs, 'satu baris spec per simbol');
        $this->assertNull($specs->first()->min);
        $this->assertNull($specs->first()->max);
    }

    public function test_seeder_is_idempotent_and_keeps_filled_specs()
    {
        (new FittingMasterSeeder)->run();

        $socket = MasterFitting::where('name', 'TS SOCKET')->firstOrFail();
        $size = $socket->sizesRelation()->where('size', '63')->firstOrFail();
        $spec = MasterFittingSpec::where('size_id', $size->id)->firstOrFail();
        $spec->update(['min' => 63, 'toleransi' => 0.3, 'max' => 63.3]);

        $fittingCount = MasterFitting::count();
        $specCount = MasterFittingSpec::count();

        (new FittingMasterSeeder)->run();

        $this->assertSame($fittingCount, MasterFitting::count(), 'jenis tidak boleh terduplikasi');
        $this->assertSame($specCount, MasterFittingSpec::count(), 'baris spec tidak boleh terduplikasi');
        $this->assertSame(63.0, (float) $spec->fresh()->min, 'nilai yang sudah diisi QC tidak boleh tertimpa');
    }
}
