<?php

namespace Tests\Feature;

use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use App\Models\Setting\Approval\ApprovalDetail;
use App\Models\Setting\Approval\ApprovalHeader;
use App\Models\Transaction\Inspection\Fitting\FittingAttachment;
use App\Models\Transaction\Inspection\Fitting\InspectionGoodsFitting;
use App\Models\Transaction\Inspection\InspectionGoodsDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Entry inspeksi Fitting: tercatat walau master spec KOSONG (data QC masih
 * berupa PDF), menandai di luar spec hanya untuk simbol yang spec-nya ada,
 * mencatat alasan tiap perubahan, dan menerima lampiran gambar.
 */
class InspectionGoodsFittingTest extends TestCase
{
    use DatabaseTransactions;

    private function fixtures()
    {
        $approvalHeader = ApprovalHeader::where('inspection_type', 3)->where('shift', 1)->first();
        if (!$approvalHeader) {
            $this->markTestSkipped('Butuh approval setting inspection_type 3 shift 1.');
        }
        $approver = ApprovalDetail::where('approval_code', $approvalHeader->approval_code)->orderBy('step')->first();
        $creator = $approver ? User::find($approver->user_id) : null;
        if (!$creator) {
            $this->markTestSkipped('Butuh approver terkonfigurasi.');
        }
        $creator->kode_kantor = $approvalHeader->location;
        $creator->save();

        return [$approvalHeader, $creator];
    }

    private function master($creatorId): array
    {
        $fitting = MasterFitting::create([
            'code' => 'FTG-TEST', 'name' => 'FTG TEST', 'measurement_count' => 3,
            'status' => 1, 'user_id' => $creatorId,
        ]);
        $withSpec = MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'D', 'order' => 1,
            'uom' => 'mm', 'status' => 1, 'user_id' => $creatorId,
        ]);
        $withoutSpec = MasterFittingSymbol::create([
            'fitting_id' => $fitting->id, 'symbol' => 'L', 'order' => 2,
            'uom' => 'mm', 'status' => 1, 'user_id' => $creatorId,
        ]);
        $size = MasterFittingSize::create([
            'fitting_id' => $fitting->id, 'size' => '63', 'status' => 1, 'user_id' => $creatorId,
        ]);
        // hanya D yang punya spec; L sengaja dibiarkan kosong
        MasterFittingSpec::create([
            'size_id' => $size->id, 'symbol_id' => $withSpec->id,
            'min' => 63, 'toleransi' => 0.3, 'max' => 63.3, 'user_id' => $creatorId,
        ]);
        MasterFittingSpec::create([
            'size_id' => $size->id, 'symbol_id' => $withoutSpec->id,
            'min' => null, 'toleransi' => null, 'max' => null, 'user_id' => $creatorId,
        ]);

        return [$fitting, $withSpec, $withoutSpec, $size];
    }

    public function test_fitting_entry_is_recorded_even_without_master_spec()
    {
        [$approvalHeader, $creator] = $this->fixtures();
        $this->actingAs($creator);
        [$fitting, $symbolD, $symbolL, $size] = $this->master($creator->id);

        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $detail = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();

        $values = [];
        foreach ([1, 2, 3] as $sample) {
            $values[] = ['symbol_id' => $symbolD->id, 'sample_no' => $sample, 'value' => $sample === 2 ? 70 : 63.1];
            $values[] = ['symbol_id' => $symbolL->id, 'sample_no' => $sample, 'value' => 124 + $sample];
        }

        $this->postJson(route('addInspectionGoodsFitting'), [
            'detail_inspection_code_id' => $detail->detail_inspection_code,
            'fitting_id' => $fitting->id,
            'size_id' => $size->id,
            'qty' => '20', 'standard' => 'SNI', 'no_pp' => 'PP-1', 'customer' => 'PT Uji',
            'inspector' => $creator->id, 'time' => '08:30',
            'remark' => 'uji',
            'values' => $values,
        ])->assertOk();

        $entry = InspectionGoodsFitting::where('inspection_detail', $detail->detail_inspection_code)->firstOrFail();
        $this->assertStringContainsString('FTG', $entry->inspection_sub_detail);
        $this->assertSame('FTG TEST', $entry->jenis_snapshot);
        $this->assertSame('63', $entry->size_snapshot);
        $this->assertSame(6, $entry->valuesRelation()->count());

        $detail->refresh();
        $this->assertSame(1, (int) $detail->length, 'shift harus ikut aktif seperti entry pipa/BE-TS');

        $payload = $this->getJson(route('getInspectionGoodsFittings', ['inspection_detail' => $detail->detail_inspection_code]))
            ->assertOk()->json('data.0');

        $bySymbol = collect($payload['symbols'])->keyBy('symbol');
        // simbol dengan spec: nilai 70 di luar 63 - 63.3
        $this->assertSame(
            [false, true, false],
            collect($bySymbol['D']['samples'])->pluck('out_of_spec')->all()
        );
        // simbol tanpa spec: tidak pernah ditandai, dan batasnya null
        $this->assertNull($bySymbol['L']['min']);
        $this->assertSame(
            [false, false, false],
            collect($bySymbol['L']['samples'])->pluck('out_of_spec')->all()
        );

        $this->assertDatabaseHas('inspection_goods_fittings_logs', [
            'inspection_sub_detail' => $entry->inspection_sub_detail,
            'reason' => 'created by system',
        ]);
    }

    public function test_shift_containing_only_fitting_entries_can_be_locked()
    {
        [$approvalHeader, $creator] = $this->fixtures();
        $this->actingAs($creator);
        [$fitting, $symbolD, , $size] = $this->master($creator->id);

        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $detail = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();

        // tanpa entry apa pun, lock harus ditolak
        $this->postJson(route('lockInspectionGoods'), ['detail_inspection_code' => $detail->detail_inspection_code])
            ->assertStatus(400);

        $this->postJson(route('addInspectionGoodsFitting'), [
            'detail_inspection_code_id' => $detail->detail_inspection_code,
            'fitting_id' => $fitting->id, 'size_id' => $size->id,
            'inspector' => $creator->id,
            'values' => [['symbol_id' => $symbolD->id, 'sample_no' => 1, 'value' => 63.1]],
        ])->assertOk();

        $this->postJson(route('lockInspectionGoods'), ['detail_inspection_code' => $detail->detail_inspection_code])
            ->assertOk();

        $detail->refresh();
        $this->assertSame(1, (int) $detail->lock);

        // setelah terkunci, entry tidak boleh ditambah atau diubah
        $this->postJson(route('addInspectionGoodsFitting'), [
            'detail_inspection_code_id' => $detail->detail_inspection_code,
            'fitting_id' => $fitting->id, 'size_id' => $size->id,
            'inspector' => $creator->id,
            'values' => [['symbol_id' => $symbolD->id, 'sample_no' => 1, 'value' => 63.2]],
        ])->assertStatus(400);
    }

    public function test_update_requires_a_reason_and_keeps_the_previous_state_in_the_log()
    {
        [$approvalHeader, $creator] = $this->fixtures();
        $this->actingAs($creator);
        [$fitting, $symbolD, , $size] = $this->master($creator->id);

        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $detail = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();

        $this->postJson(route('addInspectionGoodsFitting'), [
            'detail_inspection_code_id' => $detail->detail_inspection_code,
            'fitting_id' => $fitting->id, 'size_id' => $size->id,
            'inspector' => $creator->id,
            'values' => [['symbol_id' => $symbolD->id, 'sample_no' => 1, 'value' => 63.1]],
        ])->assertOk();

        $entry = InspectionGoodsFitting::where('inspection_detail', $detail->detail_inspection_code)->firstOrFail();

        // tanpa alasan ditolak
        $this->postJson(route('updateInspectionGoodsFitting'), [
            'inspection_sub_detail' => $entry->inspection_sub_detail,
            'inspector' => $creator->id,
            'values' => [['symbol_id' => $symbolD->id, 'sample_no' => 1, 'value' => 63.2]],
        ])->assertStatus(422);

        $this->postJson(route('updateInspectionGoodsFitting'), [
            'inspection_sub_detail' => $entry->inspection_sub_detail,
            'reason' => 'salah ketik angka',
            'inspector' => $creator->id,
            'qty' => '25',
            'values' => [['symbol_id' => $symbolD->id, 'sample_no' => 1, 'value' => 63.2]],
        ])->assertOk();

        $entry->refresh();
        $this->assertSame('25', $entry->qty);
        $this->assertSame('63.2000', (string) $entry->valuesRelation()->first()->value);

        $log = \App\Models\Transaction\Inspection\Fitting\InspectionGoodsFittingLog::where('inspection_sub_detail', $entry->inspection_sub_detail)
            ->where('reason', 'salah ketik angka')->firstOrFail();
        $this->assertStringContainsString('63.1', $log->payload, 'log harus menyimpan nilai SEBELUM diubah');
    }

    public function test_shift_report_renders_and_refuses_shifts_without_fitting()
    {
        [$approvalHeader, $creator] = $this->fixtures();
        $this->actingAs($creator);
        [$fitting, $symbolD, , $size] = $this->master($creator->id);

        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $withFitting = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();
        $withoutFitting = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 2)->firstOrFail();

        $this->postJson(route('addInspectionGoodsFitting'), [
            'detail_inspection_code_id' => $withFitting->detail_inspection_code,
            'fitting_id' => $fitting->id, 'size_id' => $size->id,
            'inspector' => $creator->id,
            'values' => [['symbol_id' => $symbolD->id, 'sample_no' => 1, 'value' => 63.1]],
        ])->assertOk();

        $this->post(route('uploadFittingAttachment'), [
            'owner_type' => 'entry',
            'owner_key' => InspectionGoodsFitting::where('inspection_detail', $withFitting->detail_inspection_code)->firstOrFail()->inspection_sub_detail,
            'kind' => 'drawing',
            'attachment' => UploadedFile::fake()->image('gambar.png', 40, 40),
        ])->assertOk();

        $pdf = $this->get('exportInspectionGoodFitting/' . str_replace('/', '_', $withFitting->detail_inspection_code))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->getContent();

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertStringContainsString('/Image', $pdf, 'lampiran gambar harus ikut tercetak di laporan');

        // shift tanpa entry fitting: 404 ramah, bukan 500
        $this->get('exportInspectionGoodFitting/' . str_replace('/', '_', $withoutFitting->detail_inspection_code))
            ->assertStatus(404);
    }

    public function test_shift_excel_mirrors_the_pdf_sheet()
    {
        [$approvalHeader, $creator] = $this->fixtures();
        $this->actingAs($creator);
        [$fitting, $symbolD, $symbolL, $size] = $this->master($creator->id);

        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $withFitting = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();
        $withoutFitting = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 2)->firstOrFail();

        $values = [];
        foreach ([1, 2, 3] as $sample) {
            // sample 2 pada D sengaja di luar spec 63 - 63.3
            $values[] = ['symbol_id' => $symbolD->id, 'sample_no' => $sample, 'value' => $sample === 2 ? 70 : 63.1];
            $values[] = ['symbol_id' => $symbolL->id, 'sample_no' => $sample, 'value' => 124 + $sample];
        }

        $this->postJson(route('addInspectionGoodsFitting'), [
            'detail_inspection_code_id' => $withFitting->detail_inspection_code,
            'fitting_id' => $fitting->id, 'size_id' => $size->id,
            'qty' => '20', 'standard' => 'SNI', 'no_pp' => 'PP-1', 'customer' => 'PT Uji',
            'inspector' => $creator->id, 'time' => '08:30', 'remark' => 'uji excel',
            'values' => $values,
        ])->assertOk();

        $entry = InspectionGoodsFitting::where('inspection_detail', $withFitting->detail_inspection_code)->firstOrFail();
        $this->post(route('uploadFittingAttachment'), [
            'owner_type' => 'entry', 'owner_key' => $entry->inspection_sub_detail,
            'kind' => 'drawing', 'attachment' => UploadedFile::fake()->image('gambar.png', 40, 40),
        ])->assertOk();

        $response = $this->get('exportInspectionGoodFittingExcel/' . str_replace('/', '_', $withFitting->detail_inspection_code))
            ->assertOk();
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));

        $path = $response->baseResponse->getFile()->getPathname();
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();
        $grid = $sheet->toArray(null, true, false, false);
        $flat = collect($grid)->map(function ($row) { return implode('|', array_map('strval', $row)); })->implode("\n");

        $this->assertStringContainsString('INSPECTION REPORT — FITTING', $flat);
        $this->assertStringContainsString('FTG TEST — 63', $flat, 'judul blok = jenis + ukuran');
        $this->assertStringContainsString('Standard : SNI', $flat);
        $this->assertStringContainsString('Keterangan : uji excel', $flat);
        $this->assertStringContainsString('D (mm)', $flat);
        // simbol dengan spec tampil rentangnya, simbol tanpa spec tetap "-"
        $this->assertStringContainsString('SPEC|63 - 63.3|-', $flat);
        $this->assertStringContainsString('Factory Manager', $flat);

        // sel di luar spec diberi latar merah muda; yang masuk spec tidak
        $specRow = collect($grid)->search(function ($row) { return ($row[0] ?? null) === 'SPEC'; }) + 1;
        $this->assertSame(
            'FFF8D7DA',
            $sheet->getStyle('B' . ($specRow + 2))->getFill()->getStartColor()->getARGB(),
            'nilai 70 di luar spec harus ditandai'
        );
        $this->assertNotSame(
            'FFF8D7DA',
            $sheet->getStyle('B' . ($specRow + 1))->getFill()->getStartColor()->getARGB()
        );
        $this->assertNotSame(
            'FFF8D7DA',
            $sheet->getStyle('C' . ($specRow + 2))->getFill()->getStartColor()->getARGB(),
            'simbol tanpa spec tidak boleh pernah ditandai'
        );

        $this->assertCount(1, $sheet->getDrawingCollection(), 'lampiran gambar ikut disisipkan');

        // shift tanpa entry fitting: 404 ramah, bukan 500
        $this->get('exportInspectionGoodFittingExcel/' . str_replace('/', '_', $withoutFitting->detail_inspection_code))
            ->assertStatus(404);
    }

    public function test_image_attachment_can_be_uploaded_listed_and_served()
    {
        [$approvalHeader, $creator] = $this->fixtures();
        $this->actingAs($creator);
        [$fitting, $symbolD, , $size] = $this->master($creator->id);

        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $detail = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();

        $this->postJson(route('addInspectionGoodsFitting'), [
            'detail_inspection_code_id' => $detail->detail_inspection_code,
            'fitting_id' => $fitting->id, 'size_id' => $size->id,
            'inspector' => $creator->id,
            'values' => [['symbol_id' => $symbolD->id, 'sample_no' => 1, 'value' => 63.1]],
        ])->assertOk();

        $entry = InspectionGoodsFitting::where('inspection_detail', $detail->detail_inspection_code)->firstOrFail();

        $this->post(route('uploadFittingAttachment'), [
            'owner_type' => 'entry',
            'owner_key' => $entry->inspection_sub_detail,
            'kind' => 'drawing',
            'attachment' => UploadedFile::fake()->image('gambar.png', 40, 40),
        ])->assertOk();

        $listed = $this->getJson(route('getFittingAttachments', [
            'owner_type' => 'entry', 'owner_key' => $entry->inspection_sub_detail,
        ]))->assertOk()->json('data');

        $this->assertCount(1, $listed);
        $this->assertSame('gambar.png', $listed[0]['file_name']);
        $this->assertArrayNotHasKey('content', $listed[0], 'daftar tidak boleh ikut menarik isi berkas');

        $this->get(route('showFittingAttachment', ['id' => $listed[0]['id']]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        // berkas non-gambar ditolak (postJson: UI mengunggah lewat AJAX,
        // jadi yang relevan 422, bukan redirect balik ke form)
        $this->postJson(route('uploadFittingAttachment'), [
            'owner_type' => 'entry',
            'owner_key' => $entry->inspection_sub_detail,
            'kind' => 'drawing',
            'attachment' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        ])->assertStatus(422);

        $this->assertSame(1, FittingAttachment::where('owner_key', $entry->inspection_sub_detail)->count());
    }
}
