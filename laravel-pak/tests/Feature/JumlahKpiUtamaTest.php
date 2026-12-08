<?php

namespace Tests\Feature;

use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\User;
use App\Services\KpiScoreCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JumlahKpiUtamaTest extends TestCase
{
    use RefreshDatabase;

    public function test_jumlah_kpi_utama_mengabaikan_kpi_wajib(): void
    {
        $karyawan = User::factory()->create(['akses' => 'user']);
        $admin = User::factory()->admin()->create();
        $periode = now()->year;

        KpiIndividu::factory()->menungguAdmin()->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode,
            'no_urut' => '1',
            'nama' => 'Ketepatan Laporan Bulanan',
            'induk' => null,
            'sub' => null,
            'bobot' => 40,
        ]);
        KpiIndividu::factory()->menungguAdmin()->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode,
            'no_urut' => '2a',
            'nama' => 'a. Desain Modul',
            'induk' => 'Pengembangan Sistem',
            'sub' => 'Proyek',
            'bobot' => 30,
        ]);
        KpiIndividu::factory()->menungguAdmin()->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode,
            'no_urut' => '2b',
            'nama' => 'b. Implementasi Modul',
            'induk' => 'Pengembangan Sistem',
            'sub' => 'Proyek',
            'bobot' => 30,
        ]);
        KpiIndividu::factory()->menungguAdmin()->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode,
            'no_urut' => '3',
            'nama' => 'Kepatuhan Kehadiran',
            'induk' => null,
            'sub' => 'KPI Wajib',
            'bobot' => 0,
        ]);
        KpiIndividu::factory()->menungguAdmin()->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode,
            'no_urut' => '4',
            'nama' => 'Kepatuhan K3',
            'induk' => null,
            'sub' => 'KPI Wajib',
            'bobot' => 0,
        ]);

        $daftar = KpiIndividu::untukKaryawanPeriode($karyawan->nik, $periode)
            ->urutNoUrut()
            ->orderBy('id')
            ->get();

        $this->assertSame(2, KpiIndividu::jumlahKpiUtama($daftar));
        $this->assertSame(0, KpiIndividu::jumlahKpiUtama($daftar->where('sub', 'KPI Wajib')));

        $pending = $this->actingAs($admin)
            ->getJson(route('kpi-approval.pending', ['periode' => $periode]))
            ->assertOk()
            ->json('data');

        $baris = collect($pending)->firstWhere('karyawan_nik', $karyawan->nik);
        $this->assertNotNull($baris);
        $this->assertSame(2, $baris['jumlah_kpi']);
    }

    public function test_rekap_mengabaikan_kpi_wajib_dan_baris_judul_serta_mengelompokkan_sub_kpi(): void
    {
        $karyawan = User::factory()->create(['akses' => 'user']);
        $admin = User::factory()->admin()->create();
        $periode = now()->year;

        $kpiMandiri = KpiIndividu::factory()->aktif()->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode,
            'no_urut' => '1',
            'nama' => 'Penyelesaian Audit Internal',
            'induk' => null,
            'sub' => null,
            'bobot' => 40,
        ]);

        // Baris judul sub-KPI (bobot 0, spasi berlebih + titik dua di akhir): tidak pernah dinilai.
        KpiIndividu::factory()->aktif()->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode,
            'no_urut' => '2',
            'nama' => 'Transformasi   Digital : ',
            'induk' => null,
            'sub' => 'Strategis',
            'bobot' => 0,
        ]);
        $subA = KpiIndividu::factory()->aktif()->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode,
            'no_urut' => '2a',
            'nama' => 'a. Migrasi Infrastruktur',
            'induk' => 'Transformasi Digital',
            'sub' => 'Strategis',
            'bobot' => 30,
        ]);
        $subB = KpiIndividu::factory()->aktif()->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode,
            'no_urut' => '2b',
            'nama' => 'b. Integrasi Layanan',
            'induk' => 'Transformasi Digital',
            'sub' => 'Strategis',
            'bobot' => 30,
        ]);

        // KPI Wajib dibuat otomatis dan tidak pernah dinilai.
        foreach (['3' => 'Disiplin Kerja', '4' => 'Budaya K3'] as $noUrut => $namaWajib) {
            KpiIndividu::factory()->aktif()->create([
                'karyawan_id' => $karyawan->nik,
                'periode' => $periode,
                'no_urut' => $noUrut,
                'nama' => $namaWajib,
                'induk' => null,
                'sub' => 'KPI Wajib',
                'bobot' => 0,
            ]);
        }

        $calculator = app(KpiScoreCalculator::class);

        $awal = $calculator->rekapSemuaKaryawan($periode)->firstWhere('nik', $karyawan->nik);
        $this->assertNotNull($awal);
        $this->assertSame(2, $awal['kpi_total']);
        $this->assertSame(0, $awal['kpi_dinilai']);

        // KPI mandiri disetujui, tapi baru 1 dari 2 sub-KPI yang disetujui pada periode aktif.
        KpiCapaianKuartal::factory()->create([
            'kpi_individu_id' => $kpiMandiri->id,
            'kuartal' => 'Q1',
            'bulan' => null,
            'tahun' => $periode,
            'status_penilaian' => 'disetujui',
            'skor_final' => 4,
        ]);
        KpiCapaianKuartal::factory()->create([
            'kpi_individu_id' => $subA->id,
            'kuartal' => 'Q1',
            'bulan' => null,
            'tahun' => $periode,
            'status_penilaian' => 'disetujui',
            'skor_final' => 4,
        ]);
        KpiCapaianKuartal::factory()->menungguAdmin()->create([
            'kpi_individu_id' => $subB->id,
            'kuartal' => 'Q1',
            'bulan' => null,
            'tahun' => $periode,
        ]);
        KpiCapaianKuartal::factory()->create([
            'kpi_individu_id' => $subB->id,
            'kuartal' => 'Q4',
            'bulan' => null,
            'tahun' => $periode - 1,
            'status_penilaian' => 'disetujui',
            'skor_final' => 4,
        ]);

        $sebagian = $calculator->rekapSemuaKaryawan($periode)->firstWhere('nik', $karyawan->nik);
        $this->assertSame(2, $sebagian['kpi_total']);
        $this->assertSame(1, $sebagian['kpi_dinilai']);

        // Setelah seluruh sub-KPI pada kelompok tersebut punya capaian disetujui, kelompok dihitung dinilai.
        KpiCapaianKuartal::factory()->create([
            'kpi_individu_id' => $subB->id,
            'kuartal' => 'Q2',
            'bulan' => null,
            'tahun' => $periode,
            'status_penilaian' => 'disetujui',
            'skor_final' => 3,
        ]);

        $dataLaporan = $this->actingAs($admin)
            ->getJson(route('laporan.kpi.data', ['periode' => $periode]))
            ->assertOk()
            ->json('data');

        $lengkap = collect($dataLaporan)->firstWhere('nik', $karyawan->nik);
        $this->assertNotNull($lengkap);
        $this->assertSame(2, $lengkap['kpi_total']);
        $this->assertSame(2, $lengkap['kpi_dinilai']);
    }

    public function test_rekap_mengurutkan_no_urut_sebelum_menghitung_kelompok_sub_kpi(): void
    {
        $karyawan = User::factory()->create(['akses' => 'user']);
        $periode = now()->year;

        // Disimpan terbalik (1b dulu baru 1a) tanpa induk supaya pengelompokan bergantung pada urutan no_urut.
        KpiIndividu::factory()->aktif()->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode,
            'no_urut' => '1b',
            'nama' => 'b. Tahap Evaluasi',
            'induk' => null,
            'sub' => 'Operasional',
            'bobot' => 50,
        ]);
        KpiIndividu::factory()->aktif()->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode,
            'no_urut' => '1a',
            'nama' => 'a. Tahap Perencanaan',
            'induk' => null,
            'sub' => 'Operasional',
            'bobot' => 50,
        ]);

        $rekap = app(KpiScoreCalculator::class)->rekapSemuaKaryawan($periode)->firstWhere('nik', $karyawan->nik);

        $this->assertNotNull($rekap);
        $this->assertSame(1, $rekap['kpi_total']);
        $this->assertSame(0, $rekap['kpi_dinilai']);
    }
}
