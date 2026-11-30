<?php

namespace Tests\Feature;

use App\Models\AtasanKaryawan;
use App\Models\KpiIndividu;
use App\Models\User;
use App\Services\JadwalApprovalKpi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiRevisiTargetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_revisi_satu_kpi_tanpa_mengganggu_yang_lain(): void
    {
        $this->mock(JadwalApprovalKpi::class)->shouldReceive('alasanTertutup')->andReturn(null);
        $admin = User::factory()->create(['akses' => 'admin']);
        $karyawan = User::factory()->create();
        [$salah, $benar] = KpiIndividu::factory()->count(2)->create([
            'karyawan_id' => $karyawan->nik, 'periode' => now()->year, 'status_approval' => 'menunggu_admin', 'bobot' => 10,
        ]);

        $this->actingAs($admin)->postJson("/kpi-approval/kpi/{$salah->id}/revisi", ['catatan' => 'target salah'])->assertOk();
        $this->actingAs($admin)->postJson("/kpi-approval/{$karyawan->nik}/approve?periode=".now()->year)->assertOk();

        $this->assertSame('revisi', $salah->fresh()->status_approval);
        $this->assertSame('aktif', $benar->fresh()->status_approval);
    }

    public function test_5_kpi_3_approve_2_revisi_lalu_2_itu_mengulang_dari_awal(): void
    {
        $this->mock(JadwalApprovalKpi::class)->shouldReceive('alasanTertutup')->andReturn(null);
        [$a1, $a2, $admin] = [User::factory()->create(['akses' => 'atasan']), User::factory()->create(['akses' => 'atasan']), User::factory()->create(['akses' => 'admin'])];
        $karyawan = User::factory()->create();
        $tahun = now()->year;
        AtasanKaryawan::create(['atasan_nik' => $a1->nik, 'karyawan_nik' => $karyawan->nik, 'periode' => $tahun]);
        AtasanKaryawan::create(['atasan_nik' => $a2->nik, 'karyawan_nik' => $a1->nik, 'periode' => $tahun]);
        $kpi = KpiIndividu::factory()->count(5)->create(['karyawan_id' => $karyawan->nik, 'periode' => $tahun, 'status_approval' => 'menunggu_atasan', 'bobot' => 10]);

        foreach ($kpi->take(3) as $k) {
            $this->actingAs($a1)->postJson("/atasan/kpi/{$k->id}/approve")->assertOk();
        }
        foreach ($kpi->slice(3) as $k) {
            $this->actingAs($a1)->postJson("/atasan/kpi/{$k->id}/reject", ['jenis' => 'revisi', 'catatan_penolakan' => 'perbaiki'])->assertOk();
        }
        // Atasan 2 mengembalikan 1 dari 3, sisanya tetap lanjut
        $this->actingAs($a2)->postJson("/atasan/kpi-persetujuan/kpi/{$kpi[0]->id}/revisi", ['catatan' => 'cek target'])->assertOk();
        $this->actingAs($a2)->postJson("/atasan/kpi-persetujuan/{$karyawan->nik}/approve?periode={$tahun}", ['catatan_atasan_2' => 'ok'])->assertOk();
        $this->actingAs($admin)->postJson("/kpi-approval/{$karyawan->nik}/approve?periode={$tahun}")->assertOk();

        $status = fn () => KpiIndividu::where('karyawan_id', $karyawan->nik)->orderBy('id')->pluck('status_approval')->all();
        $this->assertSame(['revisi', 'aktif', 'aktif', 'revisi', 'revisi'], $status());

        // karyawan memperbaiki -> kembali ke Atasan 1, yang sudah aktif tidak tersentuh
        $this->actingAs($karyawan)->postJson('/kpi-individu', [
            'id' => $kpi[3]->id, 'nama' => 'KPI diperbaiki', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 10,
            'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly', 'periode' => $tahun,
        ])->assertOk();
        $this->assertSame(['revisi', 'aktif', 'aktif', 'menunggu_atasan', 'revisi'], $status());
    }

    public function test_riwayat_bisa_dilihat_atasan_2_tapi_tidak_oleh_atasan_lain(): void
    {
        [$a1, $a2, $lain] = User::factory()->count(3)->create(['akses' => 'atasan'])->all();
        $karyawan = User::factory()->create();
        AtasanKaryawan::create(['atasan_nik' => $a1->nik, 'karyawan_nik' => $karyawan->nik, 'periode' => now()->year]);
        AtasanKaryawan::create(['atasan_nik' => $a2->nik, 'karyawan_nik' => $a1->nik, 'periode' => now()->year]);
        $kpi = KpiIndividu::factory()->create(['karyawan_id' => $karyawan->nik, 'periode' => now()->year]);

        $this->actingAs($a2)->getJson("/kpi-riwayat/target-kpi/{$kpi->id}")->assertOk();
        $this->actingAs($lain)->getJson("/kpi-riwayat/target-kpi/{$kpi->id}")->assertNotFound();
    }

    public function test_revisi_dan_tolak_menghasilkan_status_berbeda_dan_wajib_catatan(): void
    {
        $this->mock(JadwalApprovalKpi::class)->shouldReceive('alasanTertutup')->andReturn(null);
        $atasan = User::factory()->create(['akses' => 'atasan']);
        $karyawan = User::factory()->create();
        AtasanKaryawan::create(['atasan_nik' => $atasan->nik, 'karyawan_nik' => $karyawan->nik, 'periode' => now()->year]);

        foreach (['revisi' => 'revisi', 'tolak' => 'ditolak'] as $jenis => $status) {
            $kpi = KpiIndividu::factory()->create(['karyawan_id' => $karyawan->nik, 'periode' => now()->year, 'status_approval' => 'menunggu_atasan']);

            $this->actingAs($atasan)->postJson("/atasan/kpi/{$kpi->id}/reject", ['jenis' => $jenis])->assertStatus(422);
            $this->actingAs($atasan)->postJson("/atasan/kpi/{$kpi->id}/reject", ['jenis' => $jenis, 'catatan_penolakan' => 'cek lagi'])->assertOk();

            $this->assertSame($status, $kpi->fresh()->status_approval);
        }
    }
}
