<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Menjaga hasil ekstraksi FITTING 2026.xlsx tetap utuh: jumlah jenis,
 * kumpulan simbol per jenis, dan jenis-jenis bernama mirip yang mudah
 * tertukar.
 */
class FittingMasterDataFileTest extends TestCase
{
    private function data(): array
    {
        $path = database_path('seeders/data/fitting_master.json');
        $this->assertFileExists($path);

        return json_decode(file_get_contents($path), true);
    }

    public function test_file_contains_every_fitting_type()
    {
        $data = $this->data();
        $this->assertGreaterThanOrEqual(80, count($data));

        $names = array_column($data, 'name');
        foreach (['TS SOCKET', 'ALL BELL BEND 90', 'BELL BEND 90', 'DRESSER JOINT', 'SADLE BELL BRANCH 2026', 'FLANGE SOCKET'] as $expected) {
            $this->assertContains($expected, $names, $expected . ' hilang dari hasil ekstraksi');
        }
        $this->assertNotContains('KOSONG', $names);
        $this->assertNotContains('INSPECTION REPORT', $names);
    }

    public function test_symbol_sets_match_the_source_sheets()
    {
        $byName = collect($this->data())->keyBy('name');

        $this->assertSame(['D', 'L', 'Z', 't'], array_column($byName['TS SOCKET']['symbols'], 'symbol'));
        $this->assertSame(['D', 'Z', 'L', 't', 'R'], array_column($byName['ALL BELL BEND 90']['symbols'], 'symbol'));
        // jenis bernama mirip tapi simbolnya beda — jangan digabung
        $this->assertSame(['D', 'Z', 'L 1', 'L 2', 't', 'R'], array_column($byName['BELL BEND 90']['symbols'], 'symbol'));
        // jenis dengan simbol terbanyak
        $this->assertCount(12, $byName['ALL FLANGE TEE FLANGE BRANCH']['symbols']);
    }

    public function test_sizes_are_uppercase_and_unique()
    {
        foreach ($this->data() as $fitting) {
            $this->assertSame(array_values(array_unique($fitting['sizes'])), $fitting['sizes'], $fitting['name']);
            foreach ($fitting['sizes'] as $size) {
                $this->assertSame(mb_strtoupper($size), $size, $fitting['name'] . ' ukuran harus uppercase');
            }
        }
    }
}
