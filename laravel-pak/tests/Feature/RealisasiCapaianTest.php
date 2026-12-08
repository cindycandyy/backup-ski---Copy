<?php

namespace Tests\Feature;

use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RealisasiCapaianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function filePdf(string $nama = 'bukti.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nama,
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"
        );
    }

    private function buatKpi(User $user, array $atribut = []): KpiIndividu
    {
        return KpiIndividu::create(array_merge([
            'karyawan_id' => $user->nik,
            'nama' => 'Penyusunan Dokumen Prosedur',
            'tipe_kpi' => 'Teknis Individu',
            'target' => '4 Dokumen',
            'satuan' => 'Jumlah',
            'bobot' => 100,
            'polaritas' => 'Maximize',
            'tipe_validitas' => 'DOKUMEN',
            'frekuensi' => 'Quarterly',
            'status' => 'aktif',
            'status_approval' => 'aktif',
            'periode' => now()->year,
        ], $atribut));
    }

    private function uploadCapaian(User $user, array $payload)
    {
        return $this->actingAs($user)->post(
            route('kpi.capaian.store'),
            $payload,
            ['Accept' => 'application/json']
        );
    }

    public function test_cara_jumlah_akumulasi_kuartal_dan_nilai_akhir(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user);
        $tahun = now()->year;

        $inputPerKuartal = ['Q1' => 0, 'Q2' => 2, 'Q3' => 0, 'Q4' => 2];
        $responTerakhir = null;

        foreach ($inputPerKuartal as $kuartal => $realisasi) {
            $responTerakhir = $this->uploadCapaian($user, [
                'kpi_individu_id' => $kpi->id,
                'kuartal' => $kuartal,
                'tahun' => (string) $tahun,
                'target_angka' => 4,
                'satuan_realisasi' => 'Dokumen',
                'realisasi' => $realisasi,
                'dokumen_pendukung' => [$this->filePdf("bukti_{$kuartal}.pdf")],
            ]);
            $responTerakhir->assertOk();
        }

        $baris = KpiCapaianKuartal::withoutGlobalScope('terkirim')
            ->where('kpi_individu_id', $kpi->id)
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('kuartal');

        $this->assertSame(0.0, (float) $baris['Q1']->persentase_capaian);
        $this->assertSame(50.0, (float) $baris['Q2']->persentase_capaian);
        $this->assertSame(50.0, (float) $baris['Q3']->persentase_capaian);
        $this->assertSame(100.0, (float) $baris['Q4']->persentase_capaian);
        $this->assertSame(1, $baris['Q1']->klaim_skor);
        $this->assertSame(2, $baris['Q2']->klaim_skor);
        $this->assertSame(2, $baris['Q3']->klaim_skor);
        $this->assertSame(4, $baris['Q4']->klaim_skor);

        $this->assertTrue($responTerakhir->json('nilai_terakhir'));
        $this->assertEquals(100.0, $responTerakhir->json('achievement'));
        $this->assertEquals(100.0, $responTerakhir->json('total_pencapaian'));
    }

    public function test_satuan_persen_memakai_cara_terakhir(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, [
            'nama' => 'Tingkat Penyelesaian SLA',
            'target' => '100%',
            'satuan' => '%',
        ]);
        $tahun = now()->year;

        foreach (['Q1' => 50, 'Q2' => 80] as $kuartal => $realisasi) {
            $this->uploadCapaian($user, [
                'kpi_individu_id' => $kpi->id,
                'kuartal' => $kuartal,
                'tahun' => (string) $tahun,
                'target_angka' => 100,
                'satuan_realisasi' => '%',
                'realisasi' => $realisasi,
                'dokumen_pendukung' => [$this->filePdf("sla_{$kuartal}.pdf")],
            ])->assertOk();
        }

        $dataRes = $this->actingAs($user)->getJson(route('kpi.data', ['periode' => $tahun]))->assertOk();
        $item = collect($dataRes->json('data'))->firstWhere('id', $kpi->id);

        $this->assertSame('terakhir', $item['cara_hitung']);
        $this->assertTrue($item['nilai_terakhir']);
        $this->assertEquals(50.0, $item['capaian']['Q1']);
        $this->assertEquals(80.0, $item['capaian']['Q2']);
        $this->assertNull($item['capaian']['Q3']);
        $this->assertEquals(80.0, $item['achievement']);
    }

    public function test_polaritas_minimize_dengan_target_nol(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, [
            'nama' => 'Kecelakaan Kerja',
            'target' => 'Nihil',
            'satuan' => 'Kejadian',
            'polaritas' => 'Minimize',
        ]);
        $tahun = now()->year;

        $r1 = $this->uploadCapaian($user, [
            'kpi_individu_id' => $kpi->id,
            'kuartal' => 'Q1',
            'tahun' => (string) $tahun,
            'target_angka' => 0,
            'satuan_realisasi' => 'Kejadian',
            'realisasi' => 0,
            'dokumen_pendukung' => [$this->filePdf('q1.pdf')],
        ])->assertOk();

        $this->assertEquals(100.0, $r1->json('capaian.Q1'));
        $this->assertEquals(100.0, $r1->json('achievement'));

        $r2 = $this->uploadCapaian($user, [
            'kpi_individu_id' => $kpi->id,
            'kuartal' => 'Q2',
            'tahun' => (string) $tahun,
            'target_angka' => 0,
            'satuan_realisasi' => 'Kejadian',
            'realisasi' => 1,
            'dokumen_pendukung' => [$this->filePdf('q2.pdf')],
        ])->assertOk();

        $this->assertEquals(0.0, $r2->json('capaian.Q2'));
        $this->assertEquals(0.0, $r2->json('achievement'));
    }

    public function test_target_dan_satuan_terkunci_setelah_kuartal_dikirim(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user);
        $tahun = now()->year;

        $this->uploadCapaian($user, [
            'kpi_individu_id' => $kpi->id,
            'kuartal' => 'Q1',
            'tahun' => (string) $tahun,
            'target_angka' => 4,
            'satuan_realisasi' => 'Dokumen',
            'realisasi' => 2,
            'dokumen_pendukung' => [$this->filePdf('q1.pdf')],
        ])->assertOk();

        $this->actingAs($user)->postJson(route('kpi.capaian.kirim'), [
            'kuartal' => 'Q1',
            'tahun' => (string) $tahun,
        ])->assertOk();

        $dataRes = $this->actingAs($user)->getJson(route('kpi.data', ['periode' => $tahun]))->assertOk();
        $item = collect($dataRes->json('data'))->firstWhere('id', $kpi->id);
        $this->assertTrue($item['target_terkunci']);

        // Kirim Q2 dengan target & satuan berbeda: harus diabaikan karena Q1 sudah terkirim.
        $r2 = $this->uploadCapaian($user, [
            'kpi_individu_id' => $kpi->id,
            'kuartal' => 'Q2',
            'tahun' => (string) $tahun,
            'target_angka' => 10,
            'satuan_realisasi' => 'Laporan',
            'realisasi' => 2,
            'dokumen_pendukung' => [$this->filePdf('q2.pdf')],
        ])->assertOk();

        $kpi->refresh();
        $this->assertSame(4.0, (float) $kpi->target_angka);
        $this->assertSame('Dokumen', $kpi->satuan_realisasi);
        $this->assertEquals(100.0, $r2->json('capaian.Q2'));

        $q1 = KpiCapaianKuartal::withoutGlobalScope('terkirim')
            ->where('kpi_individu_id', $kpi->id)
            ->where('kuartal', 'Q1')
            ->first();
        $this->assertSame('menunggu_atasan_1', $q1->status_penilaian);
    }

    public function test_hapus_draft_menghitung_ulang_kuartal_berikutnya(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user);
        $tahun = now()->year;

        foreach (['Q1' => 2, 'Q2' => 1] as $kuartal => $realisasi) {
            $this->uploadCapaian($user, [
                'kpi_individu_id' => $kpi->id,
                'kuartal' => $kuartal,
                'tahun' => (string) $tahun,
                'target_angka' => 4,
                'satuan_realisasi' => 'Dokumen',
                'realisasi' => $realisasi,
                'dokumen_pendukung' => [$this->filePdf("{$kuartal}.pdf")],
            ])->assertOk();
        }

        $q1 = KpiCapaianKuartal::withoutGlobalScope('terkirim')
            ->where('kpi_individu_id', $kpi->id)->where('kuartal', 'Q1')->firstOrFail();
        $q2 = KpiCapaianKuartal::withoutGlobalScope('terkirim')
            ->where('kpi_individu_id', $kpi->id)->where('kuartal', 'Q2')->firstOrFail();

        $this->assertSame(75.0, (float) $q2->persentase_capaian);
        $this->assertSame(3, $q2->klaim_skor);

        $this->actingAs($user)->deleteJson(route('kpi.capaian.destroy', $q1->id))->assertOk();

        $q2->refresh();
        $this->assertSame(25.0, (float) $q2->persentase_capaian);
        $this->assertSame(1, $q2->klaim_skor);
    }

    public function test_satuan_saran_dan_target_saran(): void
    {
        $kpiLha = new KpiIndividu(['nama' => 'Audit Internal', 'satuan' => 'Jumlah LHA', 'target' => '10 LHA']);
        $this->assertSame('LHA', $kpiLha->satuanSaran());
        $this->assertSame(10.0, $kpiLha->targetSaran());

        $kpiNihil = new KpiIndividu(['nama' => 'Temuan Kepatuhan', 'satuan' => 'Kejadian', 'target' => 'Nihil']);
        $this->assertSame('Kejadian', $kpiNihil->satuanSaran());
        $this->assertSame(0.0, $kpiNihil->targetSaran());

        $kpiPersen = new KpiIndividu(['nama' => 'Realisasi Program Kerja', 'satuan' => 'Jumlah', 'target' => '95%']);
        $this->assertSame('%', $kpiPersen->satuanSaran());
        $this->assertSame(95.0, $kpiPersen->targetSaran());

        $kpiRibuan = new KpiIndividu(['nama' => 'Pendapatan Usaha', 'satuan' => '', 'target' => '480.000']);
        $this->assertSame('Rupiah', $kpiRibuan->satuanSaran());
        $this->assertSame(480000.0, $kpiRibuan->targetSaran());
    }
}
