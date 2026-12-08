<?php

namespace Tests\Feature;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingLog;
use App\Services\FittingMasterWriter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FittingMasterWriterTest extends TestCase
{
    use DatabaseTransactions;

    private function writer(): FittingMasterWriter
    {
        return new FittingMasterWriter(1);
    }

    private function fitting(): MasterFitting
    {
        return MasterFitting::create([
            'code' => 'WRITER-TEST', 'name' => 'WRITER TEST',
            'measurement_count' => 5, 'status' => 1, 'user_id' => 1,
        ]);
    }

    public function test_update_logs_only_changed_fields_with_old_and_new_value()
    {
        $fitting = $this->fitting();
        MasterFittingLog::where('fitting_id', $fitting->id)->delete();

        $this->writer()->update($fitting, ['name' => 'WRITER TEST BARU', 'measurement_count' => 5], [
            'fitting_id' => $fitting->id, 'target_type' => 'fitting', 'label' => 'WRITER TEST',
        ]);

        $logs = MasterFittingLog::where('fitting_id', $fitting->id)->get();
        $this->assertCount(1, $logs, 'measurement_count tidak berubah, tidak boleh ikut dicatat');
        $this->assertSame('name', $logs[0]->field);
        $this->assertSame('WRITER TEST', $logs[0]->old_value);
        $this->assertSame('WRITER TEST BARU', $logs[0]->new_value);
        $this->assertSame('update', $logs[0]->action);
        $this->assertSame(1, (int) $logs[0]->user_id);
        $this->assertSame('WRITER TEST BARU', $fitting->fresh()->name);
    }

    public function test_create_and_delete_are_recorded()
    {
        $fitting = $this->fitting();
        MasterFittingLog::where('fitting_id', $fitting->id)->delete();

        $this->writer()->delete($fitting, [
            'fitting_id' => $fitting->id, 'target_type' => 'fitting', 'label' => 'WRITER TEST',
        ]);

        $log = MasterFittingLog::where('fitting_id', $fitting->id)->firstOrFail();
        $this->assertSame('delete', $log->action);
        $this->assertNull(MasterFitting::find($fitting->id));
    }

    public function test_import_action_is_labelled_differently()
    {
        $fitting = $this->fitting();
        MasterFittingLog::where('fitting_id', $fitting->id)->delete();

        $this->writer()->update($fitting, ['name' => 'DARI IMPORT'], [
            'fitting_id' => $fitting->id, 'target_type' => 'fitting',
            'label' => 'WRITER TEST', 'action' => 'import',
        ]);

        $this->assertSame('import', MasterFittingLog::where('fitting_id', $fitting->id)->firstOrFail()->action);
    }

    public function test_decimal_is_normalised_and_rejects_rubbish()
    {
        $this->assertSame('63.3', FittingMasterWriter::normalizeDecimal('63,3'));
        $this->assertNull(FittingMasterWriter::normalizeDecimal(''));
        $this->assertNull(FittingMasterWriter::normalizeDecimal(null));

        $this->expectException(ValidationException::class);
        FittingMasterWriter::normalizeDecimal('enam puluh');
    }
}
