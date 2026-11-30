<?php

namespace Tests\Feature;

use App\Helper\BetsSpec;
use App\Models\Master\Machine;
use App\Models\Master\MasterProduct;
use App\Models\Setting\Approval\ApprovalDetail;
use App\Models\Setting\Approval\ApprovalHeader;
use App\Models\Transaction\Inspection\InspectionGoodsBets;
use App\Models\Transaction\Inspection\InspectionGoodsDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Entry Bell End / TS End: tambah dengan snapshot spec, lock shift hanya-bets,
 * tolak produk tanpa spec, tolak mutasi pasca-lock, reject membuka kembali.
 */
class InspectionGoodsBetsTest extends TestCase
{
    use DatabaseTransactions;

    // Kolom legacy master_product NOT NULL tanpa default di schema (lihat
    // BetsSpecSeederTest) — tanpa ini MasterProduct::create gagal di DB.
    private function legacyMasterProductDefaults(): array
    {
        return [
            'berat_pcs' => '0', 'berat' => '0', 'kode_ts' => 'TS', 'kode_be' => 'BE',
            'marking_2' => '', 'formula' => '', 'min_od' => '0', 'toleransi_od' => '0',
            'marking_od' => '', 'max_od' => '0', 'avg_od' => '0', 'min_wt' => '0',
            'toleransi_wt' => '0', 'marking_wt' => '', 'max_wt' => '0', 'avg_wt' => '0',
            'measure_used' => 'Micrometer',
        ];
    }

    private function fixtures()
    {
        $approvalHeader = ApprovalHeader::where('inspection_type', 3)->where('shift', 1)->first();
        $machine = Machine::where('status', 1)->first();
        if (!$approvalHeader || !$machine) {
            $this->markTestSkipped('Butuh approval setting type 3 shift 1 dan mesin aktif.');
        }
        $approver = ApprovalDetail::where('approval_code', $approvalHeader->approval_code)->orderBy('step')->first();
        $creator = $approver ? User::find($approver->user_id) : null;
        if (!$creator) {
            $this->markTestSkipped('Butuh approver terkonfigurasi.');
        }
        $creator->kode_kantor = $approvalHeader->location;
        $creator->save();

        return [$approvalHeader, $machine, $creator];
    }

    public function test_bets_entry_lifecycle()
    {
        [$approvalHeader, $machine, $creator] = $this->fixtures();
        $this->actingAs($creator);

        $productWithSpec = MasterProduct::create(array_merge($this->legacyMasterProductDefaults(), [
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM', 'marking' => 'TEST-BETS-SPEC',
            'user_id' => $creator->id,
            'min_be_d' => '63', 'max_be_d' => '63.3', 'min_be_exp' => '77', 'max_be_exp' => '77.3',
            'min_be_e' => '115', 'max_be_e' => '120',
        ]));
        $productNoSpec = MasterProduct::create(array_merge($this->legacyMasterProductDefaults(), [
            'seri' => 'X', 'join' => 'TEST', 'ukuran' => '1 MM', 'marking' => 'TEST-BETS-NOSPEC',
            'user_id' => $creator->id,
        ]));

        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $detail = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();

        $payload = [
            'detail_inspection_code_id' => $detail->detail_inspection_code,
            'bets_type' => BetsSpec::TYPE_BE,
            'product' => $productWithSpec->id,
            'machine_id' => $machine->id,
            'inspector' => $creator->id,
            'length_of_pipe' => 6.15,
            'bets_remark' => 'test',
            'p1_r1_1' => 64.3, 'p1_r1_2' => 64.5, 'p1_r1_3' => 64.5,
            'p1_r2_1' => 64.4, 'p1_r2_2' => 64.4, 'p1_r2_3' => 64.3,
            'p3_1' => 129.7, 'p3_2' => 129.4, 'p3_3' => 129.5,
        ];

        // produk tanpa spec BE ditolak
        $this->postJson(route('addInspectionGoodsBets'), array_merge($payload, ['product' => $productNoSpec->id]))
            ->assertStatus(400);
        // tanpa satu pun nilai ukur ditolak
        $noValues = array_diff_key($payload, array_flip(BetsSpec::MEASUREMENT_FIELDS));
        $this->postJson(route('addInspectionGoodsBets'), $noValues)->assertStatus(422);

        $this->postJson(route('addInspectionGoodsBets'), $payload)->assertOk();

        $bets = InspectionGoodsBets::where('inspection_detail', $detail->detail_inspection_code)->firstOrFail();
        $this->assertSame(1, (int) $bets->type);
        $this->assertSame('63', $bets->p1_min);          // snapshot dari master
        $this->assertSame('120', $bets->p3_max);
        $this->assertStringContainsString('BETS', $bets->inspection_sub_detail);
        $detail->refresh();
        $this->assertSame(1, (int) $detail->length);     // tombol shift aktif
        $this->assertDatabaseHas('inspection_goods_bets_logs', [
            'inspection_sub_detail' => $bets->inspection_sub_detail, 'remark' => 'created by system',
        ]);

        // lock shift yang HANYA berisi entry bets
        $this->postJson(route('lockInspectionGoods'), ['detail_inspection_code' => $detail->detail_inspection_code])
            ->assertOk();
        $bets->refresh();
        $this->assertSame(1, (int) $bets->status);

        // tambah entry pasca-lock ditolak
        $this->postJson(route('addInspectionGoodsBets'), $payload)->assertStatus(400);

        // reject approver -> bets ikut terbuka (status 0)
        $this->postJson(route('updateInspectionGoodsApproval'), [
            'inspection_type' => 3, 'type' => 1,
            'transaction_code' => $detail->detail_inspection_code,
            'approval_insepection_goods_shift_id' => 2,
            'ig_remark' => 'Revisi BE/TS.',
        ])->assertOk();
        $bets->refresh();
        $this->assertSame(0, (int) $bets->status);
    }

    public function test_bets_entry_update_requires_reason_and_writes_log()
    {
        [$approvalHeader, $machine, $creator] = $this->fixtures();
        $this->actingAs($creator);

        $product = MasterProduct::create(array_merge($this->legacyMasterProductDefaults(), [
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM', 'marking' => 'TEST-BETS-UPD',
            'user_id' => $creator->id, 'min_ts_d1' => '63', 'max_ts_d1' => '63.4',
            'min_ts_d2' => '62.56', 'max_ts_d2' => '62.76', 'min_ts_l' => '63', 'max_ts_l' => '73',
        ]));
        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $detail = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();
        $this->postJson(route('addInspectionGoodsBets'), [
            'detail_inspection_code_id' => $detail->detail_inspection_code,
            'bets_type' => BetsSpec::TYPE_TS, 'product' => $product->id,
            'machine_id' => $machine->id, 'inspector' => $creator->id,
            'p1_r1_1' => 63.1,
        ])->assertOk();
        $bets = InspectionGoodsBets::where('inspection_detail', $detail->detail_inspection_code)->firstOrFail();

        // tanpa reason ditolak
        $this->postJson(route('updateInspectionGoodsBets'), [
            'inspection_sub_detail' => $bets->inspection_sub_detail,
            'machine_id' => $machine->id, 'inspector' => $creator->id, 'p1_r1_1' => 63.2,
        ])->assertStatus(422);

        $this->postJson(route('updateInspectionGoodsBets'), [
            'inspection_sub_detail' => $bets->inspection_sub_detail,
            'machine_id' => $machine->id, 'inspector' => $creator->id,
            'p1_r1_1' => 63.2, 'reason' => 'salah baca jangka sorong',
        ])->assertOk();

        $bets->refresh();
        $this->assertSame(63.2, (float) $bets->p1_r1_1);
        $this->assertDatabaseHas('inspection_goods_bets_logs', [
            'inspection_sub_detail' => $bets->inspection_sub_detail, 'remark' => 'salah baca jangka sorong',
        ]);

        // list endpoint
        $list = $this->getJson(route('getInspectionGoodsBets') . '?inspection_detail=' . urlencode($detail->detail_inspection_code))
            ->assertOk()->json();
        $this->assertCount(1, $list['data']);
        $this->assertCount(2, $list['logs'][$bets->inspection_sub_detail]); // created + updated
    }

    public function test_bets_report_pdf_streams()
    {
        [$approvalHeader, $machine, $creator] = $this->fixtures();
        $this->actingAs($creator);
        $product = MasterProduct::create(array_merge($this->legacyMasterProductDefaults(), [
            'seri' => 'S-6,3', 'join' => 'TEST', 'ukuran' => '63 MM', 'marking' => 'TEST-BETS-RPT',
            'user_id' => $creator->id, 'min_be_d' => '63', 'max_be_d' => '63.3',
            'min_be_exp' => '77', 'max_be_exp' => '77.3', 'min_be_e' => '115', 'max_be_e' => '120',
        ]));
        $code = $this->postJson(route('addInspectionGoodsHeader'), ['location_id' => $approvalHeader->location])
            ->assertOk()->json('data.inspection_code');
        $detail = InspectionGoodsDetail::where('inspection_code', $code)->where('shift', 1)->firstOrFail();
        $this->postJson(route('addInspectionGoodsBets'), [
            'detail_inspection_code_id' => $detail->detail_inspection_code,
            'bets_type' => BetsSpec::TYPE_BE, 'product' => $product->id,
            'machine_id' => $machine->id, 'inspector' => $creator->id, 'p1_r1_1' => 64.5,
        ])->assertOk();

        $this->get('exportInspectionGoodBets/' . str_replace('/', '_', $detail->detail_inspection_code))
            ->assertOk();
    }

    public function test_bets_resume_excel_downloads()
    {
        [$approvalHeader, , $creator] = $this->fixtures();
        $this->actingAs($creator);
        $this->get('exportInspectionGoodBetsResume?month=' . date('Y-m'))->assertOk();
    }
}
