<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TutupSistemTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tanpa_pengaturan_sistem_tidak_pernah_ditutup(): void
    {
        $this->actingAs(User::factory()->create(['akses' => 'user']))->get('/kpi-individu')->assertOk();
    }

    public function test_sebelum_waktu_tutup_masih_bisa_dipakai(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 23, 58, 0, 'Asia/Jakarta'));
        Setting::set('sistem_ditutup_pada', '2026-12-16T00:00');

        $this->actingAs(User::factory()->create(['akses' => 'user']))->get('/kpi-individu')->assertOk();
    }

    public function test_setelah_waktu_tutup_non_admin_diblokir_dan_di_logout(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 0, 0, 1, 'Asia/Jakarta'));
        Setting::set('sistem_ditutup_pada', '2026-12-16T00:00');
        Setting::set('sistem_ditutup_pesan', 'Sistem sedang dimigrasikan.');

        $this->actingAs(User::factory()->create(['akses' => 'user']))
            ->get('/kpi-individu')
            ->assertStatus(503)
            ->assertSee('Demo sistem ditutup')
            ->assertSee('Sistem sedang dimigrasikan.');
        $this->assertGuest();
    }

    public function test_setelah_waktu_tutup_request_json_dijawab_503(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 0, 0, 1, 'Asia/Jakarta'));
        Setting::set('sistem_ditutup_pada', '2026-12-16T00:00');

        $this->actingAs(User::factory()->create(['akses' => 'user']))
            ->getJson('/kpi-individu/data')
            ->assertStatus(503)
            ->assertJsonPath('pesan', 'gagal');
    }

    public function test_admin_dan_halaman_login_tidak_ikut_dikunci(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 0, 0, 1, 'Asia/Jakarta'));
        Setting::set('sistem_ditutup_pada', '2026-12-16T00:00');

        $this->get('/login')->assertOk();
        $this->actingAs(User::factory()->create(['akses' => 'admin']))->get('/master-data/setting')->assertOk();
    }

    public function test_admin_menyimpan_dan_mengosongkan_penutupan_dari_setting(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);

        $this->actingAs($admin)->postJson('/master-data/setting/penutupan', ['ditutup_pada' => '2026-12-16T00:00', 'pesan' => 'Migrasi.'])->assertOk();
        $this->assertSame('2026-12-16T00:00', Setting::get('sistem_ditutup_pada'));
        $this->assertSame('Migrasi.', Setting::get('sistem_ditutup_pesan'));

        $this->actingAs($admin)->postJson('/master-data/setting/penutupan', ['ditutup_pada' => '', 'pesan' => 'sisa'])->assertOk();
        $this->assertNull(Setting::get('sistem_ditutup_pada'));
        $this->assertNull(Setting::get('sistem_ditutup_pesan'));

        $this->actingAs($admin)->postJson('/master-data/setting/penutupan', ['ditutup_pada' => 'besok'])->assertStatus(422);
    }
}
