<?php

namespace Tests\Feature;

use App\Models\Departemen;
use App\Models\HasilPenilaianSoftComp;
use App\Models\Jabatan;
use App\Models\JawabanSoftComp;
use App\Models\PenilaiSoftComp;
use App\Models\PenilaianDetailSoftComp;
use App\Models\PenilaianSoftComp;
use App\Models\SoalSoftComp;
use App\Models\StandarSoftComp;
use App\Models\TipeSoftComp;
use App\Models\User;
use App\Services\SoftKkjScoreCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoftKkjScoreCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private static int $kodeJabatan = 0;

    private function buatJabatan(): Jabatan
    {
        $dep = Departemen::create(['nama' => 'Departemen Uji '.uniqid()]);

        return Jabatan::create([
            'departemen_id' => $dep->id,
            'kode' => 'J'.(++self::$kodeJabatan),
            'nama' => 'Jabatan Uji',
            'urutan' => 1,
        ]);
    }

    private function buatSoal(int $std, int $jabatanId): SoalSoftComp
    {
        $tipe = TipeSoftComp::create(['nama' => 'Kategori '.uniqid(), 'urutan' => 1]);
        $soal = SoalSoftComp::create([
            'tipe_soft_comp_id' => $tipe->id,
            'kompetensi' => 'Kompetensi Uji',
            'deskripsi' => 'Deskripsi',
            'urutan' => 1,
        ]);
        StandarSoftComp::create(['soal_soft_comp_id' => $soal->id, 'jabatan_id' => $jabatanId, 'std' => $std]);

        return $soal;
    }

    private function buatSesiSelesai(string $nikPenilai, string $nik, int $periode, SoalSoftComp $soal, int $bobot): void
    {
        $penilaian = PenilaianSoftComp::create([
            'nikpenilai' => $nikPenilai,
            'nik' => $nik,
            'tgl' => now(),
            'status' => 'selesai',
            'periode' => $periode,
            'tersimpan' => 'y',
        ]);

        PenilaianDetailSoftComp::create([
            'penilaian_soft_comp_id' => $penilaian->idpenilaian,
            'soal_soft_comp_id' => $soal->id,
            'jawaban_soft_comp_id' => JawabanSoftComp::create([
                'soal_soft_comp_id' => $soal->id,
                'jawaban' => 'Opsi',
                'bobot' => $bobot,
                'nourut' => 5 - $bobot,
            ])->id,
            'bobot' => $bobot,
        ]);
    }

    public function test_agregasi_tidak_jalan_kalau_belum_semua_penilai_submit(): void
    {
        $jabatan = $this->buatJabatan();
        $dinilai = User::factory()->create(['akses' => 'user', 'jabatan_id' => $jabatan->id]);
        $penilai1 = User::factory()->create(['akses' => 'user']);
        $penilai2 = User::factory()->create(['akses' => 'user']);
        $periode = now()->year;
        $soal = $this->buatSoal(std: 4, jabatanId: $jabatan->id);

        PenilaiSoftComp::create(['nik' => $dinilai->nik, 'periode' => $periode, 'penilai_1' => $penilai1->nik, 'penilai_2' => $penilai2->nik]);
        $this->buatSesiSelesai($penilai1->nik, $dinilai->nik, $periode, $soal, bobot: 4);
        // penilai2 belum submit

        (new SoftKkjScoreCalculator(new \App\Services\OutlierCalculator))->agregasi($dinilai->nik, $periode);

        $this->assertSame(0, HasilPenilaianSoftComp::where('nik', $dinilai->nik)->count());
    }

    public function test_agregasi_menghitung_kkj_soal_dibatasi_maks_4(): void
    {
        $jabatan = $this->buatJabatan();
        $dinilai = User::factory()->create(['akses' => 'user', 'jabatan_id' => $jabatan->id]);
        $penilai1 = User::factory()->create(['akses' => 'user']);
        $periode = now()->year;
        // std rendah (2) supaya rerata/std*4 tembus di atas 4 dan harus dipangkas
        $soal = $this->buatSoal(std: 2, jabatanId: $jabatan->id);

        PenilaiSoftComp::create(['nik' => $dinilai->nik, 'periode' => $periode, 'penilai_1' => $penilai1->nik]);
        $this->buatSesiSelesai($penilai1->nik, $dinilai->nik, $periode, $soal, bobot: 4);

        (new SoftKkjScoreCalculator(new \App\Services\OutlierCalculator))->agregasi($dinilai->nik, $periode);

        $hasil = HasilPenilaianSoftComp::where('nik', $dinilai->nik)->first();
        $this->assertNotNull($hasil);
        $this->assertSame(4.0, $hasil->kkj_soal);
        $this->assertSame(4.0, $hasil->rerata_soal);
    }

    public function test_nilai_akhir_rata_rata_simpel_lintas_soal_dan_grade_sesuai_band(): void
    {
        $jabatan = $this->buatJabatan();
        $dinilai = User::factory()->create(['akses' => 'user', 'jabatan_id' => $jabatan->id]);
        $penilai1 = User::factory()->create(['akses' => 'user']);
        $periode = now()->year;

        $soal1 = $this->buatSoal(std: 4, jabatanId: $jabatan->id);
        $soal2 = $this->buatSoal(std: 4, jabatanId: $jabatan->id);

        PenilaiSoftComp::create(['nik' => $dinilai->nik, 'periode' => $periode, 'penilai_1' => $penilai1->nik]);

        $penilaian = PenilaianSoftComp::create([
            'nikpenilai' => $penilai1->nik,
            'nik' => $dinilai->nik,
            'tgl' => now(),
            'status' => 'selesai',
            'periode' => $periode,
            'tersimpan' => 'y',
        ]);

        foreach ([[$soal1, 4], [$soal2, 3]] as [$soal, $bobot]) {
            PenilaianDetailSoftComp::create([
                'penilaian_soft_comp_id' => $penilaian->idpenilaian,
                'soal_soft_comp_id' => $soal->id,
                'jawaban_soft_comp_id' => JawabanSoftComp::create([
                    'soal_soft_comp_id' => $soal->id,
                    'jawaban' => 'Opsi',
                    'bobot' => $bobot,
                    'nourut' => 5 - $bobot,
                ])->id,
                'bobot' => $bobot,
            ]);
        }

        $calc = new SoftKkjScoreCalculator(new \App\Services\OutlierCalculator);
        $calc->agregasi($dinilai->nik, $periode);

        // soal1: 4/4*4=4.0 ; soal2: 3/4*4=3.0 -> nilai_kkj = mean(4.0,3.0) = 3.5 -> band B (>3.2..3.6)
        $nilai = $calc->nilaiAkhir($dinilai->nik, $periode);
        $this->assertEqualsWithDelta(3.5, $nilai['nilai_kkj'], 0.001);
        $this->assertSame('B', $nilai['grade']);
        $this->assertEqualsWithDelta(0.7, $nilai['pak_20'], 0.001);
    }

    public function test_nilai_akhir_null_kalau_belum_ada_hasil(): void
    {
        $calc = new SoftKkjScoreCalculator(new \App\Services\OutlierCalculator);
        $this->assertNull($calc->nilaiAkhir('TP99999', now()->year));
    }
}
