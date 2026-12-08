<?php

namespace Tests\Feature;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingLog;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FittingMasterCrudTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Endpoint master dijaga canManageModule(): butuh permission
     * view-master_fitting ATAU role yang namanya mengandung "admin".
     */
    private function actAsManager(): User
    {
        $user = User::get()->first(function ($candidate) {
            return $candidate->canManageModule('view-master_fitting');
        });

        if (!$user) {
            $this->markTestSkipped('Butuh user yang boleh mengelola master (permission view-master_fitting atau role admin).');
        }

        $this->actingAs($user);

        return $user;
    }

    public function test_fitting_can_be_created_and_change_is_logged()
    {
        $this->actAsManager();

        $response = $this->postJson(route('saveFitting'), [
            'code' => 'CRUD-TEST', 'name' => 'CRUD TEST', 'measurement_count' => 5, 'status' => 1,
        ])->assertOk();

        $id = $response->json('data.id');
        $this->assertNotEmpty($id);

        $this->postJson(route('saveFitting'), [
            'id' => $id, 'code' => 'CRUD-TEST', 'name' => 'CRUD TEST UBAH', 'measurement_count' => 3, 'status' => 1,
        ])->assertOk();

        $logs = MasterFittingLog::where('fitting_id', $id)->where('action', 'update')->get();
        $this->assertSame(
            ['measurement_count', 'name'],
            $logs->pluck('field')->sort()->values()->all()
        );
        $this->assertSame('CRUD TEST', $logs->firstWhere('field', 'name')->old_value);
        $this->assertSame('CRUD TEST UBAH', $logs->firstWhere('field', 'name')->new_value);
    }

    public function test_specs_are_saved_per_size_and_reject_min_above_max()
    {
        $this->actAsManager();

        $fitting = MasterFitting::create([
            'code' => 'SPEC-TEST', 'name' => 'SPEC TEST', 'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);
        $symbol = MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'D', 'order' => 1, 'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);
        $size = MasterFittingSize::create([
            'fitting_id' => $fitting->id, 'size' => '63', 'status' => 1, 'user_id' => 1,
        ]);

        $this->postJson(route('saveFittingSpecs'), [
            'size_id' => $size->id,
            'specs' => [
                ['symbol_id' => $symbol->id, 'min' => '63,0', 'toleransi' => '0,3', 'max' => '63.3'],
            ],
        ])->assertOk();

        $spec = MasterFittingSpec::where('size_id', $size->id)->firstOrFail();
        $this->assertSame(63.0, (float) $spec->min, 'koma harus dinormalkan jadi titik');
        $this->assertSame(63.3, (float) $spec->max);

        $this->postJson(route('saveFittingSpecs'), [
            'size_id' => $size->id,
            'specs' => [
                ['symbol_id' => $symbol->id, 'min' => '70', 'toleransi' => '0.3', 'max' => '60'],
            ],
        ])->assertStatus(422);
    }

    public function test_used_fitting_cannot_be_deleted_but_can_be_deactivated()
    {
        $this->actAsManager();

        $fitting = MasterFitting::create([
            'code' => 'DEL-TEST', 'name' => 'DEL TEST', 'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);
        $symbol = MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'D', 'order' => 1, 'uom' => 'mm', 'status' => 1, 'user_id' => 1,
        ]);
        $size = MasterFittingSize::create([
            'fitting_id' => $fitting->id, 'size' => '63', 'status' => 1, 'user_id' => 1,
        ]);
        MasterFittingSpec::create([
            'size_id' => $size->id, 'symbol_id' => $symbol->id,
            'min' => 63, 'toleransi' => 0.3, 'max' => 63.3, 'user_id' => 1,
        ]);

        // ukuran yang spec-nya sudah terisi tidak boleh dihapus
        $this->postJson(route('deleteFittingRecord'), [
            'target_type' => 'size', 'id' => $size->id,
        ])->assertStatus(422);

        $this->postJson(route('saveFittingSize'), [
            'id' => $size->id, 'fitting_id' => $fitting->id, 'size' => '63', 'status' => 0,
        ])->assertOk();
        $this->assertSame(0, $size->fresh()->status);
    }
}
