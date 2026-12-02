<?php

namespace Tests\Feature;

use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guard anti-fraud: karyawan tidak boleh edit bobot/definisi KPI yang capaiannya sudah
 * mulai/selesai dinilai -- tanpa ini, bobot bisa dinaikkan SETELAH skor disetujui.
 */
class KpiEditSetelahDinilaiTest extends TestCase
{
    use RefreshDatabase;

    private function buatKpi(User $user, array $override = []): KpiIndividu
    {
        return KpiIndividu::create(array_merge([
            'karyawan_id' => $user->nik, 'nama' => 'KPI Tes', 'tipe_kpi' => 'Teknis Individu',
            'target' => '100', 'bobot' => 50, 'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly',
            'status' => 'aktif', 'status_approval' => 'aktif', 'periode' => now()->year,
        ], $override));
    }

    public function test_edit_bobot_kpi_yang_capaiannya_sudah_disetujui_ditolak(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, ['bobot' => 20]);

        KpiCapaianKuartal::create([
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q4', 'tahun' => now()->year,
            'persentase_capaian' => 100, 'klaim_skor' => 4, 'status_penilaian' => 'disetujui',
            'skor_final' => 4, 'tanggal_upload' => now(), 'diupload_oleh' => $user->nik,
        ]);

        $this->actingAs($user)->postJson('/kpi-individu', [
            'id' => $kpi->id, 'nama' => 'KPI Tes', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 90,
            'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly', 'periode' => now()->year,
        ])->assertStatus(422);

        $this->assertSame(20.0, (float) $kpi->fresh()->bobot, 'bobot tidak boleh berubah kalau edit ditolak');
    }

    public function test_edit_kpi_yang_sudah_disetujui_ditolak_walau_belum_ada_capaian(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, ['bobot' => 20]);

        $this->actingAs($user)->postJson('/kpi-individu', [
            'id' => $kpi->id, 'nama' => 'KPI Tes', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 90,
            'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly', 'periode' => now()->year,
        ])->assertStatus(422);

        $this->assertSame(20.0, (float) $kpi->fresh()->bobot);
    }

    public function test_edit_kpi_yang_masih_menunggu_atasan_masih_boleh(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, ['bobot' => 20, 'status_approval' => 'menunggu_atasan']);

        $this->actingAs($user)->postJson('/kpi-individu', [
            'id' => $kpi->id, 'nama' => 'KPI Tes', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 90,
            'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly', 'periode' => now()->year,
        ])->assertOk();

        $this->assertSame(90.0, (float) $kpi->fresh()->bobot);
        $this->assertSame('menunggu_atasan', $kpi->fresh()->status_approval, 'edit harus reset ke antrian approval');
    }
}
