<?php

namespace Tests\Unit;

use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\User;
use App\Services\KpiScoreCalculator;
use App\Services\PenilaianCapaianResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guard anti-fraud: kuartal WAJIB yang belum diisi harus dihitung sbg 0 di rata-rata
 * achievement, bukan dikecualikan -- tanpa ini karyawan bisa curang dgn cara TIDAK
 * submit evidence utk kuartal yang hasilnya jelek.
 */
class KpiScoreCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private function calculator(): KpiScoreCalculator
    {
        return new KpiScoreCalculator(app(PenilaianCapaianResolver::class));
    }

    public function test_kuartal_wajib_yang_belum_diisi_dihitung_sbg_nol(): void
    {
        $calc = $this->calculator();

        // Q2 & Q4 sengaja tidak diisi (bukan "di luar cakupan" -- KPI Quarterly wajib 4 kuartal).
        $achievement = $calc->hitungAchievement(
            ['Q1' => 100, 'Q2' => null, 'Q3' => 100, 'Q4' => null],
            ['Q1', 'Q2', 'Q3', 'Q4']
        );

        $this->assertSame(50.0, $achievement, 'Q2/Q4 kosong harus dihitung 0, avg(100,0,100,0)=50, BUKAN avg(100,100)=100');
    }

    public function test_kuartal_di_luar_cakupan_tetap_dikecualikan(): void
    {
        $calc = $this->calculator();

        // KPI Yearly cuma wajib Q4 -- Q1-Q3 null di sini bukan "belum diisi", memang di luar cakupan.
        $achievement = $calc->hitungAchievement(
            ['Q1' => null, 'Q2' => null, 'Q3' => null, 'Q4' => 80],
            ['Q4']
        );

        $this->assertSame(80.0, $achievement, 'kuartal di luar kuartalWajib tidak boleh menyeret rata-rata turun');
    }

    public function test_hitung_satu_kpi_end_to_end_dengan_kuartal_kosong(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = KpiIndividu::create([
            'karyawan_id' => $user->nik, 'nama' => 'KPI Quarterly', 'tipe_kpi' => 'Teknis Individu',
            'bobot' => 50, 'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Quarterly',
            'status' => 'aktif', 'status_approval' => 'aktif', 'periode' => now()->year,
        ]);

        // Cuma Q1 & Q3 disubmit (100%), Q2 & Q4 sengaja tidak pernah diisi.
        foreach (['Q1', 'Q3'] as $kuartal) {
            KpiCapaianKuartal::create([
                'kpi_individu_id' => $kpi->id, 'kuartal' => $kuartal, 'tahun' => now()->year,
                'persentase_capaian' => 100, 'klaim_skor' => 4, 'status_penilaian' => 'disetujui',
                'skor_final' => 4, 'tanggal_upload' => now(), 'diupload_oleh' => $user->nik,
            ]);
        }

        $hasil = $this->calculator()->hitungSatuKpi($kpi->fresh('capaianKuartal'), now()->year);

        $this->assertSame(50.0, $hasil['achievement'], 'skip 2 kuartal wajib tidak boleh menghasilkan achievement 100%');
    }

    public function test_kpi_dengan_realisasi_non_rata_memakai_nilai_kuartal_terakhir(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = KpiIndividu::create([
            'karyawan_id' => $user->nik, 'nama' => 'KPI Realisasi', 'tipe_kpi' => 'Teknis Individu',
            'satuan' => '%', 'satuan_realisasi' => '%', 'target_angka' => 100,
            'bobot' => 50, 'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Quarterly',
            'status' => 'aktif', 'status_approval' => 'aktif', 'periode' => now()->year,
        ]);
        foreach (['Q1' => 100, 'Q2' => 20] as $kuartal => $nilai) {
            KpiCapaianKuartal::create([
                'kpi_individu_id' => $kpi->id, 'kuartal' => $kuartal, 'tahun' => now()->year,
                'realisasi' => $nilai, 'persentase_capaian' => $nilai, 'klaim_skor' => 1,
                'status_penilaian' => 'disetujui', 'skor_final' => 4,
                'tanggal_upload' => now(), 'diupload_oleh' => $user->nik,
            ]);
        }

        $hasil = $this->calculator()->hitungSatuKpi($kpi->fresh('capaianKuartal'), now()->year);

        $this->assertTrue($hasil['nilai_terakhir']);
        $this->assertSame(20.0, $hasil['achievement']);
        $this->assertSame(10.0, $hasil['kontribusi']);
    }
}
