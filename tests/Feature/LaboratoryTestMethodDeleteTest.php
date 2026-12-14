<?php

namespace Tests\Feature;

use App\Models\Master\LaboratoryProductMethod;
use App\Models\Master\LaboratoryTestMethod;
use App\Models\Master\MasterProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Hapus test method di Master Lab: hanya role Admin & Super Admin, dan tidak
 * boleh menghapus method yang masih dipakai konfigurasi produk (FK restrict —
 * tanpa penjagaan ini user cuma melihat 500).
 */
class LaboratoryTestMethodDeleteTest extends TestCase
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

    private function makeMethod(int $userId): LaboratoryTestMethod
    {
        return LaboratoryTestMethod::create([
            'code' => 'UJI-DEL-' . uniqid(),
            'name' => 'Metode Uji Hapus',
            'description' => null,
            'status' => 1,
            'user_id' => $userId,
        ]);
    }

    public function test_admin_can_delete_an_unused_test_method()
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $method = $this->makeMethod($admin->id);

        $this->postJson(route('deleteLaboratoryTestMethod'), ['id' => $method->id])
            ->assertOk();

        $this->assertNull(LaboratoryTestMethod::find($method->id));
    }

    public function test_method_still_used_by_a_product_is_refused_with_a_clear_message()
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $product = MasterProduct::first();
        if (!$product) {
            $this->markTestSkipped('Butuh minimal satu master product.');
        }

        $method = $this->makeMethod($admin->id);
        LaboratoryProductMethod::create([
            'product_id' => $product->id,
            'test_method_id' => $method->id,
            'status' => 1,
            'user_id' => $admin->id,
        ]);

        $response = $this->postJson(route('deleteLaboratoryTestMethod'), ['id' => $method->id])
            ->assertStatus(422);

        $this->assertStringContainsString('masih dipakai', $response->json('errors.id.0'));
        $this->assertNotNull(LaboratoryTestMethod::find($method->id), 'method tidak boleh terhapus');
    }

    public function test_non_admin_is_refused()
    {
        $admin = $this->admin();
        $method = $this->makeMethod($admin->id);

        $plain = User::create([
            'name' => 'Operator Uji',
            'email' => 'operator.uji.' . uniqid() . '@example.test',
            'password' => bcrypt('secret'),
        ]);

        $this->actingAs($plain);
        $this->postJson(route('deleteLaboratoryTestMethod'), ['id' => $method->id])
            ->assertStatus(403);

        $this->assertNotNull(LaboratoryTestMethod::find($method->id));
    }
}
