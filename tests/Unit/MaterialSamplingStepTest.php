<?php

namespace Tests\Unit;

use App\Http\Controllers\Transaction\Inspection\InspectionMaterialController;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Form kedatangan material tidak lagi mencatat jumlah sak (permintaan QC),
 * sehingga jumlah titik sampling resin diturunkan dari berat kedatangan.
 * Ambang aslinya dalam sak: <=50 -> 6, 51-100 -> 8, 101-150 -> 13, >=151 -> 20.
 */
class MaterialSamplingStepTest extends TestCase
{
    public function test_sampling_step_follows_the_original_sack_brackets()
    {
        $this->assertSame(6, $this->step(25));      // 1 sak
        $this->assertSame(6, $this->step(1250));    // 50 sak, batas atas
        $this->assertSame(8, $this->step(1250.5));  // lewat 50 sak
        $this->assertSame(8, $this->step(2500));    // 100 sak
        $this->assertSame(13, $this->step(2525));   // 101 sak
        $this->assertSame(13, $this->step(3750));   // 150 sak
        $this->assertSame(20, $this->step(3775));   // 151 sak
        $this->assertSame(20, $this->step(10000));
    }

    private function step($weight)
    {
        $method = new ReflectionMethod(InspectionMaterialController::class, 'samplingStepFromWeight');
        $method->setAccessible(true);

        return $method->invoke(new InspectionMaterialController(), (float) $weight);
    }
}
