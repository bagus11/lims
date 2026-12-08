<?php

namespace Tests\Unit;

use App\Http\Controllers\Master\LaboratoryController;
use App\Models\Master\LaboratoryTestParameter;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Validasi master harus sejalan dengan mesin penilaian: resolveStandard()
 * menerima batas yang ditulis sebagai target ± toleransi dan mengubahnya
 * menjadi BETWEEN. Konfigurasi produksi OD (60 ± 0,4) dan WT (2,3 +0,3)
 * memang berbentuk begitu, dan dulu membuat Save Parameters selalu ditolak.
 */
class MasterLaboratoryConfigurationTest extends TestCase
{
    public function test_between_accepts_target_with_tolerance()
    {
        $this->validate([
            'source_type' => 'STATIC',
            'operator' => 'BETWEEN',
            'min_value' => '',
            'max_value' => '',
            'target_value' => '60',
            'tolerance_plus' => '0.4',
            'tolerance_minus' => '0',
        ]);

        $this->assertTrue(true, 'konfigurasi target ± toleransi diterima');
    }

    public function test_between_still_accepts_explicit_min_and_max()
    {
        $this->validate([
            'source_type' => 'STATIC',
            'operator' => 'BETWEEN',
            'min_value' => '0.6',
            'max_value' => '0.7',
        ]);

        $this->assertTrue(true, 'konfigurasi min/max tetap diterima');
    }

    public function test_between_without_any_bound_is_rejected()
    {
        $this->expectException(ValidationException::class);

        $this->validate([
            'source_type' => 'STATIC',
            'operator' => 'BETWEEN',
            'min_value' => '',
            'max_value' => '',
            'target_value' => '',
        ]);
    }

    public function test_between_with_target_but_no_tolerance_is_rejected()
    {
        $this->expectException(ValidationException::class);

        $this->validate([
            'source_type' => 'STATIC',
            'operator' => 'BETWEEN',
            'min_value' => '',
            'max_value' => '',
            'target_value' => '60',
            'tolerance_plus' => '',
            'tolerance_minus' => '',
        ]);
    }

    private function validate(array $overrides)
    {
        $configuration = array_merge([
            'test_parameter_id' => 2,
            'sequence' => 1,
            'source_type' => 'STATIC',
            'operator' => 'BETWEEN',
            'is_required' => 1,
            'measurement_count' => 8,
            'calculation_type' => 'AVG',
        ], $overrides);

        $method = new ReflectionMethod(LaboratoryController::class, 'validateConfiguration');
        $method->setAccessible(true);
        $method->invoke(
            new LaboratoryController(),
            $configuration,
            new LaboratoryTestParameter(['result_type' => 'numeric']),
            0
        );
    }
}
