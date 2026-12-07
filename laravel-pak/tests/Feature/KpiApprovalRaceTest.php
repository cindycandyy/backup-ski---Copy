<?php

namespace Tests\Feature;

use App\Models\AtasanKaryawan;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\KpiRiwayatApproval;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guard anti-fraud: nilai()/kembalikan() (atasan-1) harus re-lock & re-cek status DI DALAM
 * transaksi, sama spt gerbang atasan-2/admin -- tanpa ini, 2 request nyaris bersamaan bisa
 * sama-sama lolos cek lalu saling menimpa (double approval / approval+kembalikan bentrok).
 */
class KpiApprovalRaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_nilai_kedua_kali_pada_capaian_yang_sudah_diproses_ditolak(): void
    {
        $atasan = User::factory()->create(['akses' => 'atasan']);
        $karyawan = User::factory()->create(['akses' => 'user']);
        AtasanKaryawan::create(['atasan_nik' => $atasan->nik, 'karyawan_nik' => $karyawan->nik, 'periode' => now()->year]);

        $kpi = KpiIndividu::create([
            'karyawan_id' => $karyawan->nik, 'nama' => 'KPI Tes', 'tipe_kpi' => 'Teknis Individu',
            'bobot' => 50, 'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly',
            'status' => 'aktif', 'status_approval' => 'aktif', 'periode' => now()->year,
        ]);

        $capaian = KpiCapaianKuartal::create([
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q4', 'tahun' => now()->year,
            'persentase_capaian' => 80, 'klaim_skor' => 3, 'status_penilaian' => 'menunggu_atasan_1',
            'tanggal_upload' => now(), 'diupload_oleh' => $karyawan->nik,
        ]);

        // Panggilan pertama: berhasil menilai (status pindah ke menunggu_atasan_2).
        $this->actingAs($atasan)->postJson("/atasan/penilaian/{$capaian->id}/nilai", [
            'skor_final' => 3,
        ])->assertOk();

        // Panggilan kedua (mensimulasikan request kedua yg race, atau double-klik) pada baris
        // yang SAMA harus ditolak karena statusnya sudah bukan menunggu_atasan_1 lagi.
        $this->actingAs($atasan)->postJson("/atasan/penilaian/{$capaian->id}/nilai", [
            'skor_final' => 1,
        ])->assertStatus(404);

        $this->assertSame(3, $capaian->fresh()->skor_final, 'skor dari panggilan pertama tidak boleh tertimpa panggilan kedua');
        $this->assertSame(1, KpiRiwayatApproval::where('kpi_capaian_kuartal_id', $capaian->id)->count(), 'cuma 1 baris riwayat, bukan 2 yg saling bertentangan');
    }

    public function test_kembalikan_setelah_dinilai_ditolak(): void
    {
        $atasan = User::factory()->create(['akses' => 'atasan']);
        $karyawan = User::factory()->create(['akses' => 'user']);
        AtasanKaryawan::create(['atasan_nik' => $atasan->nik, 'karyawan_nik' => $karyawan->nik, 'periode' => now()->year]);

        $kpi = KpiIndividu::create([
            'karyawan_id' => $karyawan->nik, 'nama' => 'KPI Tes', 'tipe_kpi' => 'Teknis Individu',
            'bobot' => 50, 'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly',
            'status' => 'aktif', 'status_approval' => 'aktif', 'periode' => now()->year,
        ]);

        $capaian = KpiCapaianKuartal::create([
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q4', 'tahun' => now()->year,
            'persentase_capaian' => 80, 'klaim_skor' => 3, 'status_penilaian' => 'menunggu_atasan_1',
            'tanggal_upload' => now(), 'diupload_oleh' => $karyawan->nik,
        ]);

        $this->actingAs($atasan)->postJson("/atasan/penilaian/{$capaian->id}/nilai", [
            'skor_final' => 3,
        ])->assertOk();

        // Percobaan "kembalikan" pada baris yang barusan sudah dinilai (race dgn nilai())
        // harus ditolak, bukan diam-diam menimpa status yang sudah pindah ke menunggu_atasan_2.
        $this->actingAs($atasan)->postJson("/atasan/penilaian/{$capaian->id}/kembalikan", [
            'catatan_pengembalian' => 'revisi',
        ])->assertStatus(404);

        $this->assertSame('menunggu_atasan_2', $capaian->fresh()->status_penilaian);
    }

    public function test_keputusan_sebagai_atasan_2_muncul_di_riwayat(): void
    {
        $atasan2 = User::factory()->create(['akses' => 'atasan']);
        $karyawan = User::factory()->create(['akses' => 'user']);
        $kpi = KpiIndividu::factory()->create(['karyawan_id' => $karyawan->nik, 'nama' => 'KPI Tes', 'periode' => now()->year, 'status_approval' => 'aktif']);
        $capaian = KpiCapaianKuartal::create([
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q4', 'tahun' => now()->year,
            'persentase_capaian' => 80, 'klaim_skor' => 3, 'status_penilaian' => 'menunggu_admin',
            'tanggal_upload' => now(), 'diupload_oleh' => $karyawan->nik,
        ]);

        // belum pernah memutuskan apa pun & bukan anggota tim langsung -> riwayat kosong
        $this->actingAs($atasan2);
        $this->assertSame([], $this->getJson('/atasan/kpi/riwayat?jenis=capaian')->assertOk()->json('data'));

        $keputusan = ['aksi' => 'approve', 'tingkat' => 'atasan_2', 'oleh' => $atasan2->nik, 'created_at' => now(), 'kpi_individu_id' => $kpi->id];
        KpiRiwayatApproval::create($keputusan + ['fase' => 'capaian', 'kpi_capaian_kuartal_id' => $capaian->id]);
        KpiRiwayatApproval::create($keputusan + ['fase' => 'target_kpi']);

        $this->assertCount(1, $this->getJson('/atasan/kpi/riwayat?jenis=capaian')->json('data'));
        $this->assertSame(['KPI Tes'], array_column($this->getJson('/atasan/kpi/riwayat?jenis=target')->json('data'), 'nama'));
    }

    public function test_kpi_wajib_tidak_muncul_di_penilaian_maupun_riwayat_atasan(): void
    {
        $atasan = User::factory()->create(['akses' => 'atasan']);
        $karyawan = User::factory()->create(['akses' => 'user']);
        AtasanKaryawan::create(['atasan_nik' => $atasan->nik, 'karyawan_nik' => $karyawan->nik, 'periode' => now()->year]);
        $dasar = ['karyawan_id' => $karyawan->nik, 'periode' => now()->year, 'status_approval' => 'aktif'];
        KpiIndividu::factory()->create($dasar + ['nama' => 'KPI Biasa']);
        KpiIndividu::factory()->create($dasar + ['nama' => 'K3', 'sub' => 'KPI Wajib', 'bobot' => 0]);

        $this->actingAs($atasan);
        foreach (['/atasan/penilaian/karyawan/'.$karyawan->nik, '/atasan/kpi/riwayat?jenis=target'] as $url) {
            $this->assertSame(['KPI Biasa'], array_column($this->getJson($url)->assertOk()->json('data'), 'nama'), $url);
        }
    }
}
