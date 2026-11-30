<?php

namespace Tests\Unit;

use App\Helper\BetsSpec;
use PHPUnit\Framework\TestCase;

class BetsSpecTest extends TestCase
{
    public function test_spec_for_reads_be_columns_and_null_when_empty()
    {
        $product = (object) [
            'min_be_d' => '63', 'max_be_d' => '63.3',
            'min_be_exp' => '77', 'max_be_exp' => '77.3',
            'min_be_e' => '115', 'max_be_e' => '120',
            'min_ts_d1' => null, 'max_ts_d1' => null,
            'min_ts_d2' => null, 'max_ts_d2' => null,
            'min_ts_l' => null, 'max_ts_l' => null,
        ];

        $be = BetsSpec::specFor($product, BetsSpec::TYPE_BE);
        $this->assertSame(63.0, $be['p1']['min']);
        $this->assertSame(120.0, $be['p3']['max']);

        $this->assertNull(BetsSpec::specFor($product, BetsSpec::TYPE_TS));
    }

    public function test_is_out_of_spec()
    {
        $this->assertTrue(BetsSpec::isOutOfSpec(63, 63.3, 64.5));
        $this->assertFalse(BetsSpec::isOutOfSpec(63, 63.3, 63.1));
        $this->assertFalse(BetsSpec::isOutOfSpec(null, null, 64.5)); // tak bisa dinilai = tidak merah
        $this->assertFalse(BetsSpec::isOutOfSpec(63, 63.3, null));
    }
}
