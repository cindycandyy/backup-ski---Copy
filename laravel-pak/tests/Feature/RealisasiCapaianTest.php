<?php

namespace Tests\Feature;

use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\User;
use App\Services\KpiScoreCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RealisasiCapaianTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->user = User::factory()->create(['akses' => 'user']);
    }

    private function buatKpi(array $atribut = []): KpiIndividu
    {
        return KpiIndividu::create(array_merge([
            'karyawan_id' => $this->user->nik, 'nama' => 'Produksi', 'tipe_kpi' => 'Teknis Individu',
            'bobot' => 100, 'polaritas' => 'Maximize', 'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Quarterly',
            'status' => 'aktif', 'status_approval' => 'aktif', 'periode' => now()->year,
        ], $atribut));
    }

    private function kirim(KpiIndividu $kpi, string $kuartal, float $target, float $realisasi, string $satuan = 'Ton')
    {
        $pdf = UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");

        return $this->actingAs($this->user)->post(route('kpi.capaian.store'), [
            'kpi_individu_id' => $kpi->id, 'kuartal' => $kuartal, 'tahun' => (string) now()->year,
            'target_angka' => $target, 'realisasi' => $realisasi, 'satuan_realisasi' => $satuan,
            'dokumen_pendukung' => [$pdf],
        ], ['Accept' => 'application/json']);
    }

    private function isi(KpiIndividu $kpi, string $kuartal, float $target, float $realisasi, string $satuan = 'Ton')
    {
        return $this->kirim($kpi, $kuartal, $target, $realisasi, $satuan)->assertOk();
    }

    private function baris(KpiIndividu $kpi, string $kuartal): KpiCapaianKuartal
    {
        return KpiCapaianKuartal::withoutGlobalScope('terkirim')
            ->where('kpi_individu_id', $kpi->id)->where('kuartal', $kuartal)->firstOrFail();
    }

    private function nilaiKpi(KpiIndividu $kpi): ?float
    {
        $kpi = $kpi->fresh();
        $kpi->load(['capaianKuartal' => fn ($q) => $q->withoutGlobalScope('terkirim')]);

        return app(KpiScoreCalculator::class)->hitungSatuKpi($kpi, now()->year)['achievement'];
    }

    public function test_bar_per_kuartal_sendiri_nilai_kpi_gabungan(): void
    {
        $kpi = $this->buatKpi();

        foreach ([['Q1', 80, 85, 106.25, 106.25], ['Q2', 50, 20, 40.0, 80.77], ['Q3', 40, 40, 100.0, 85.29]] as [$q, $target, $realisasi, $bar, $gabungan]) {
            $respon = $this->isi($kpi, $q, $target, $realisasi);
            $this->assertSame($bar, (float) $this->baris($kpi, $q)->persentase_capaian);
            $this->assertSame($gabungan, (float) $respon->json('achievement'));
        }

        $this->assertSame(170.0, (float) $respon->json('gabungan.target'));

        // hapus draft Q3 -> nilai KPI kembali ke gabungan Q1+Q2
        $this->actingAs($this->user)->deleteJson(route('kpi.capaian.destroy', $this->baris($kpi, 'Q3')->id))->assertOk();
        $this->assertSame(80.77, $this->nilaiKpi($kpi));
    }

    public function test_realisasi_melebihi_target_boleh_lebih_dari_100(): void
    {
        $kpi = $this->buatKpi();

        $this->assertSame(200.0, (float) $this->isi($kpi, 'Q1', 50, 100)->json('achievement'));
        // dibatasi lebar kolom, bukan error database
        $this->isi($kpi, 'Q2', 1, 5000);
        $this->assertSame(999.99, (float) $this->baris($kpi, 'Q2')->persentase_capaian);
    }

    public function test_target_nol(): void
    {
        $nihil = $this->buatKpi(['polaritas' => 'Minimize']);
        $this->isi($nihil, 'Q1', 0, 0, 'Kejadian');
        $this->assertSame(100.0, $this->nilaiKpi($nihil));
        $this->isi($nihil, 'Q2', 0, 1, 'Kejadian');
        $this->assertSame(0.0, $this->nilaiKpi($nihil));

        // 'Zero ...' di data Excel sering berpolaritas Maximize
        $this->assertSame(0.0, KpiIndividu::hitungPersentaseRealisasi(0, 2, 'Maximize', 'Zero Temuan Major'));

        $belumAdaRencana = $this->buatKpi();
        $this->isi($belumAdaRencana, 'Q1', 0, 0);
        $this->assertNull($this->baris($belumAdaRencana, 'Q1')->persentase_capaian);
        $this->assertNull($this->nilaiKpi($belumAdaRencana));
    }

    public function test_satuan_hari_dan_kejadian_makin_kecil_makin_baik_walau_polaritas_maximize(): void
    {
        // target 4 hari: realisasi 2 -> 100%, realisasi 8 -> turun (4/8 = 50%)
        $hari = $this->buatKpi(['target' => '4 hari']);
        $this->isi($hari, 'Q1', 4, 2, 'Hari');
        $this->assertSame(100.0, (float) $this->baris($hari, 'Q1')->persentase_capaian);
        $this->isi($hari, 'Q2', 4, 8, 'Hari');
        $this->assertSame(50.0, (float) $this->baris($hari, 'Q2')->persentase_capaian);
        // "Total akumulasi" di kartu KPI memakai polaritas yang sama
        $this->assertSame('Minimize', $hari->fresh()->dataAkumulasi((int) now()->year)['polaritas_hitung']);

        $kejadian = $this->buatKpi(['target' => '4']);
        $this->isi($kejadian, 'Q1', 4, 5, 'Kejadian');
        $this->assertSame(80.0, (float) $this->baris($kejadian, 'Q1')->persentase_capaian);

        // target 0 kejadian: 0 -> 100%, 1 -> 0%
        $nol = $this->buatKpi(['target' => '0']);
        $this->isi($nol, 'Q1', 0, 0, 'Kejadian');
        $this->assertSame(100.0, (float) $this->baris($nol, 'Q1')->persentase_capaian);

        // satuan lain tetap Maximize
        $ton = $this->buatKpi(['target' => '4']);
        $this->isi($ton, 'Q1', 4, 2, 'Ton');
        $this->assertSame(50.0, (float) $this->baris($ton, 'Q1')->persentase_capaian);

        // teks target KPI induk boleh berupa persen; yang menentukan adalah satuan yang dipilih karyawan
        $persen = $this->buatKpi(['target' => '95%', 'satuan' => '%']);
        $this->isi($persen, 'Q1', 4, 2, 'Hari');
        $this->assertSame(100.0, (float) $this->baris($persen, 'Q1')->persentase_capaian);
    }

    public function test_konsolidasi_rata_rata_tetap_dirata_rata(): void
    {
        $kpi = $this->buatKpi(['data_konsolidasi' => 'Nilai Rata-Rata Akhir']);
        $this->isi($kpi, 'Q1', 80, 80);
        $this->isi($kpi, 'Q2', 50, 20);

        // (100 + 40 + 0 + 0) / 4 kuartal wajib
        $this->assertSame(35.0, $this->nilaiKpi($kpi));
    }

    public function test_satuan_terkunci_setelah_ada_kuartal_terkirim(): void
    {
        $kpi = $this->buatKpi();
        $this->isi($kpi, 'Q1', 80, 85, 'Ton');
        $this->baris($kpi, 'Q1')->update(['status_penilaian' => 'menunggu_atasan_1']);

        $this->kirim($kpi, 'Q2', 50, 20, 'Dokumen')->assertStatus(422);

        $this->assertSame('Ton', $kpi->fresh()->satuan_realisasi);
    }

    public function test_satuan_mengikuti_kuartal_sebelumnya(): void
    {
        $kpi = $this->buatKpi();
        $this->isi($kpi, 'Q1', 10, 5, 'Dokumen');

        $this->kirim($kpi, 'Q2', 10, 5, 'Kali')
            ->assertStatus(422)
            ->assertJsonValidationErrors('satuan_realisasi');
        $this->assertSame('Dokumen', $kpi->fresh()->satuan_realisasi);

        // kuartal yang sama masih boleh ganti satuan selama triwulan lain belum terisi
        $this->isi($kpi, 'Q1', 10, 5, 'Kali');
        $this->assertSame('Kali', $kpi->fresh()->satuan_realisasi);
    }

    public function test_satuan_persen_ditolak(): void
    {
        $kpi = $this->buatKpi();

        $this->actingAs($this->user)->postJson(route('kpi.capaian.store'), [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => (string) now()->year,
            'target_angka' => 80, 'realisasi' => 85, 'satuan_realisasi' => '%',
        ])->assertStatus(422)->assertJsonValidationErrors('satuan_realisasi');
    }

    public function test_satuan_saran(): void
    {
        $this->assertSame('%', (new KpiIndividu(['satuan' => '%', 'target' => '95%']))->satuanSaran());
        $this->assertSame('LHA', (new KpiIndividu(['satuan' => 'Jumlah LHA', 'target' => '10 LHA']))->satuanSaran());
    }
}
