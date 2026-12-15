<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengumumanPenilaianTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_popup_tampil_sampai_batas_2359_wib_lalu_hilang(): void
    {
        $user = User::factory()->create();

        Carbon::setTestNow(Carbon::create(2026, 12, 15, 23, 58, 0, 'Asia/Jakarta'));
        $this->actingAs($user)->get('/kpi-individu')->assertOk()->assertSee('Batas Akhir Demo Sistem');

        Carbon::setTestNow(Carbon::create(2026, 12, 16, 0, 0, 1, 'Asia/Jakarta'));
        $this->actingAs($user)->get('/kpi-individu')->assertOk()->assertDontSee('Batas Akhir Demo Sistem');
    }
}
