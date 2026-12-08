<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class FittingMasterPageTest extends TestCase
{
    public function test_page_renders_with_its_panels()
    {
        $user = User::get()->first(function ($candidate) {
            return $candidate->canManageModule('view-master_fitting');
        });
        if (!$user) {
            $this->markTestSkipped('Butuh user yang boleh mengelola master (permission view-master_fitting atau role admin).');
        }

        $this->actingAs($user)
            ->get(route('master_fitting'))
            ->assertOk()
            ->assertSee('Master Fitting')
            ->assertSee('Simbol')
            ->assertSee('Ukuran')
            ->assertSee('Spesifikasi')
            ->assertSee('Riwayat')
            ->assertSee('master/fitting/fitting.js', false);
    }
}
