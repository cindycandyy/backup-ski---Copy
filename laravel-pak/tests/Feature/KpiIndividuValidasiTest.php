<?php

namespace Tests\Feature;

use App\Models\KpiIndividu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Validasi total bobot KPI Individu tidak boleh melebihi 100% per karyawan+periode. */
class KpiIndividuValidasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_submit_kpi_baru_dalam_batas_100_persen_lolos(): void
    {
        $user = User::factory()->create(['akses' => 'user']);

        $this->actingAs($user)->postJson('/kpi-individu', [
            'nama' => 'KPI A', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 60,
            'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly', 'periode' => now()->year,
        ])->assertOk();
    }

    public function test_submit_kpi_melebihi_100_persen_ditolak(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        KpiIndividu::factory()->create(['karyawan_id' => $user->nik, 'bobot' => 60, 'periode' => now()->year]);

        $this->actingAs($user)->postJson('/kpi-individu', [
            'nama' => 'KPI B', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 50,
            'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly', 'periode' => now()->year,
        ])->assertStatus(422)->assertJsonValidationErrors('bobot');
    }

    public function test_edit_kpi_sendiri_exclude_dari_perhitungan(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = KpiIndividu::factory()->create(['karyawan_id' => $user->nik, 'bobot' => 60, 'periode' => now()->year]);

        $this->actingAs($user)->postJson('/kpi-individu', [
            'id' => $kpi->id, 'nama' => 'KPI A edit', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 80,
            'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly', 'periode' => now()->year,
        ])->assertOk();
    }

    public function test_pengajuan_dengan_sub_kpi_dibuat_satu_kpi_per_sub(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $data = [
            'nama' => 'Manajemen Risiko', 'tipe_kpi' => 'Teknis Individu', 'tipe_validitas' => 'DOKUMEN',
            'frekuensi' => 'Quarterly', 'periode' => now()->year,
            'sub_kpi' => [['nama' => 'Identifikasi', 'bobot' => 60, 'target' => '90%'], ['nama' => 'b. Mitigasi', 'bobot' => 50]],
        ];

        $this->actingAs($user)->postJson('/kpi-individu', $data)->assertStatus(422)->assertJsonValidationErrors('bobot');
        $this->assertSame(0, KpiIndividu::count());

        $data['sub_kpi'][1]['bobot'] = 40;
        $this->postJson('/kpi-individu', $data)->assertOk();

        $this->assertSame(
            [['a. Identifikasi', 'Manajemen Risiko', '90%'], ['b. Mitigasi', 'Manajemen Risiko', null]],
            KpiIndividu::orderBy('id')->get()->map(fn ($k) => [$k->nama, $k->induk, $k->target])->all()
        );
    }

    public function test_admin_bisa_menambah_kpi_dengan_sub_dan_langsung_aktif(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);
        $user = User::factory()->create(['akses' => 'user']);

        $this->actingAs($admin)->postJson('/master-data/kpi-individu/'.$user->nik, [
            'nama' => 'Manajemen Risiko', 'tipe_kpi' => 'Teknis Individu', 'tipe_validitas' => 'DOKUMEN',
            'frekuensi' => 'Quarterly', 'periode' => now()->year,
            'sub_kpi' => [['nama' => 'Identifikasi', 'bobot' => 30], ['nama' => 'Mitigasi', 'bobot' => 20]],
        ])->assertOk();

        $this->assertSame(
            [[$user->nik, 'a. Identifikasi', 'aktif'], [$user->nik, 'b. Mitigasi', 'aktif']],
            KpiIndividu::orderBy('id')->get()->map(fn ($k) => [$k->karyawan_id, $k->nama, $k->status_approval])->all()
        );
    }

    public function test_sub_kpi_dihitung_sebagai_satu_kpi_utama(): void
    {
        $kpi = fn (string $nama, ?string $induk = null) => new KpiIndividu(['nama' => $nama, 'induk' => $induk]);

        $this->assertSame(4, KpiIndividu::jumlahKpiUtama([
            $kpi('Laba Bersih'),
            $kpi('a. Identifikasi', 'Manajemen Risiko'), $kpi('b. Mitigasi', 'Manajemen Risiko'),
            $kpi('Kepatuhan :'), $kpi('a. Perjanjian', 'Kepatuhan'), $kpi('b. Laporan', 'Kepatuhan'),
            $kpi('a. Pelatihan', 'Pengembangan'),
        ]));
    }

    public function test_bobot_laba_bersih_harus_sesuai_jabatan(): void
    {
        $user = User::factory()->create(['akses' => 'user', 'jabatan' => 'VP Pengadaan']);
        $data = [
            'nama' => 'Laba Bersih', 'tipe_kpi' => 'Teknis Unit Kerja', 'bobot' => 5,
            'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Quarterly', 'periode' => now()->year,
        ];

        $this->actingAs($user)->postJson('/kpi-individu', $data)
            ->assertStatus(422)->assertJsonValidationErrors('bobot');
        $this->assertStringContainsString('harus 4%', $this->postJson('/kpi-individu', $data)->json('errors.bobot.0'));

        $this->postJson('/kpi-individu', [...$data, 'bobot' => 4])->assertOk();
    }

    public function test_laba_bersih_jabatan_tanpa_aturan_dan_kpi_lain_tidak_dicek(): void
    {
        $user = User::factory()->create(['akses' => 'user', 'jabatan' => 'AVP Pabrik']);
        $this->actingAs($user)->postJson('/kpi-individu', [
            'nama' => 'Laba Bersih', 'tipe_kpi' => 'Teknis Unit Kerja', 'bobot' => 7,
            'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Quarterly', 'periode' => now()->year,
        ])->assertOk();

        $vp = User::factory()->create(['akses' => 'user', 'jabatan' => 'VP Pengadaan']);
        $this->actingAs($vp)->postJson('/kpi-individu', [
            'nama' => 'Efisiensi Biaya', 'tipe_kpi' => 'Teknis Unit Kerja', 'bobot' => 9,
            'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Quarterly', 'periode' => now()->year,
        ])->assertOk();
    }
}
