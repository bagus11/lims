<?php

namespace Tests\Feature;

use App\Models\Master\MasterProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pensiunkan produk tanpa menghapusnya: produk nonaktif hilang dari dropdown
 * transaksi tapi tetap terbaca di transaksi lama. Hapus permanen hanya untuk
 * Admin & Super Admin dan hanya bila produknya belum pernah dipakai.
 */
class MasterProductStatusTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $admin = User::whereHas('roles', function ($q) {
            $q->where('name', 'like', '%admin%');
        })->first();

        if (!$admin) {
            $this->markTestSkipped('Butuh satu user dengan role mengandung "admin".');
        }

        return $admin;
    }

    private function makeProduct(int $userId, string $suffix): MasterProduct
    {
        return MasterProduct::create([
            'seri' => 'UJI', 'join' => 'TS', 'ukuran' => $suffix . ' X 6 MTR',
            'marking' => 'UJI ' . $suffix, 'berat_pcs' => '1', 'berat' => '',
            'kode_ts' => 'T' . $suffix, 'kode_be' => '', 'marking_2' => 'UJI ' . $suffix,
            'formula' => 'R00', 'min_od' => '63', 'toleransi_od' => '0.3', 'marking_od' => '63 + 0.3',
            'max_od' => '63.3', 'avg_od' => '63.15', 'min_wt' => '4.7', 'toleransi_wt' => '0.7',
            'marking_wt' => '4.7 + 0.7', 'max_wt' => '5.4', 'avg_wt' => '5.05',
            'user_id' => $userId,
        ]);
    }

    public function test_new_product_defaults_to_active()
    {
        $admin = $this->admin();
        $product = $this->makeProduct($admin->id, 'A1');

        $this->assertSame(1, (int) $product->fresh()->status);
    }

    public function test_deactivated_product_disappears_from_the_active_list_only()
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $product = $this->makeProduct($admin->id, 'A2');

        $this->postJson(route('updateStatusMasterProduct'), ['id' => $product->id, 'status' => 0])
            ->assertOk();
        $this->assertSame(0, (int) $product->fresh()->status);

        $active = collect($this->getJson(route('getActiveMasterProduct'))->assertOk()->json('data'))
            ->pluck('id')->all();
        $all = collect($this->getJson(route('getMasterProduct'))->assertOk()->json('data'))
            ->pluck('id')->all();

        $this->assertNotContains($product->id, $active, 'produk nonaktif tidak boleh muncul di dropdown transaksi');
        $this->assertContains($product->id, $all, 'halaman master harus tetap menampilkannya supaya bisa diaktifkan lagi');

        // perubahan status terekam di riwayat produk
        $this->assertTrue(
            DB::table('log_master_product')->where('marking', $product->marking)->where('status', 0)->exists(),
            'nonaktif harus ikut tercatat di log'
        );

        $this->postJson(route('updateStatusMasterProduct'), ['id' => $product->id, 'status' => 1])->assertOk();
        $this->assertSame(1, (int) $product->fresh()->status);
    }

    public function test_unused_product_can_be_deleted_but_used_one_is_refused()
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $unused = $this->makeProduct($admin->id, 'A3');
        $this->postJson(route('deleteMasterProduct'), ['id' => $unused->id])->assertOk();
        $this->assertNull(MasterProduct::find($unused->id));

        // dipakai konfigurasi Master Lab — salah satu dari dua FK RESTRICT,
        // jadi tanpa penjagaan di controller MySQL yang menolak lewat 500
        $used = $this->makeProduct($admin->id, 'A4');
        $method = \App\Models\Master\LaboratoryTestMethod::create([
            'code' => 'UJI-DEL-' . uniqid(), 'name' => 'Metode Uji', 'status' => 1, 'user_id' => $admin->id,
        ]);
        \App\Models\Master\LaboratoryProductMethod::create([
            'product_id' => $used->id, 'test_method_id' => $method->id,
            'status' => 1, 'user_id' => $admin->id,
        ]);

        $response = $this->postJson(route('deleteMasterProduct'), ['id' => $used->id])->assertStatus(422);
        $this->assertStringContainsString('masih dipakai', $response->json('errors.id.0'));
        $this->assertStringContainsString('Master Lab', $response->json('errors.id.0'));
        $this->assertNotNull(MasterProduct::find($used->id), 'produk terpakai tidak boleh terhapus');
    }

    public function test_non_admin_cannot_delete()
    {
        $admin = $this->admin();
        $product = $this->makeProduct($admin->id, 'A5');

        $plain = User::create([
            'name' => 'Operator Produk',
            'email' => 'operator.produk.' . uniqid() . '@example.test',
            'password' => bcrypt('secret'),
        ]);

        $this->actingAs($plain);
        $this->postJson(route('deleteMasterProduct'), ['id' => $product->id])->assertStatus(403);
        $this->assertNotNull(MasterProduct::find($product->id));
    }

    public function test_reupload_updates_in_place_and_keeps_id_and_status()
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $product = $this->makeProduct($admin->id, 'A6');
        $product->update(['status' => 0]);
        $originalId = $product->id;

        $csv = "seri,join,ukuran,marking,berat_pcs,berat,kode_ts,kode_ts_2,kode_be,kode_be_2,marking_2,formula,min_od,toleransi_od,marking_od,avg_od,max_od,min_wt,toleransi_wt,marking_wt,avg_wt,max_wt\n"
            . "UJI,TS,A6 X 6 MTR,UJI A6,2,,TA6,,,,UJI A6,R01,63,0.3,63 + 0.3,63.15,63.3,4.8,0.7,4.8 + 0.7,5.15,5.5\n";

        $this->post(route('uploadMasterProduct'), [
            'upload_file' => UploadedFile::fake()->createWithContent('produk.csv', $csv),
        ])->assertOk();

        $after = MasterProduct::where('marking', 'UJI A6')->get();
        $this->assertCount(1, $after, 'unggah ulang tidak boleh menggandakan baris');
        $this->assertSame($originalId, $after->first()->id, 'id produk harus tetap — transaksi lama menunjuk id ini');
        $this->assertSame('4.8', $after->first()->min_wt, 'nilai barunya tetap masuk');
        $this->assertSame(0, (int) $after->first()->status, 'produk yang dipensiunkan tidak boleh hidup lagi karena diunggah ulang');
    }
}
