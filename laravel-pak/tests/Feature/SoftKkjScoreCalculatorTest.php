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
            'jawaban_soft_comp_id' => JawabanSoftComp::updateOrCreate(
                ['soal_soft_comp_id' => $soal->id, 'bobot' => $bobot],
                ['jawaban' => 'Opsi', 'nourut' => 6 - $bobot]
            )->id,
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

    public function test_agregasi_menghitung_kkj_soal_dibatasi_maks_5(): void
    {
        $jabatan = $this->buatJabatan();
        $dinilai = User::factory()->create(['akses' => 'user', 'jabatan_id' => $jabatan->id]);
        $penilai1 = User::factory()->create(['akses' => 'user']);
        $periode = now()->year;
        // std rendah (2) supaya rerata/std*5 tembus di atas 5 dan harus dipangkas (5/2*5=12.5)
        $soal = $this->buatSoal(std: 2, jabatanId: $jabatan->id);

        PenilaiSoftComp::create(['nik' => $dinilai->nik, 'periode' => $periode, 'penilai_1' => $penilai1->nik]);
        $this->buatSesiSelesai($penilai1->nik, $dinilai->nik, $periode, $soal, bobot: 5);

        (new SoftKkjScoreCalculator(new \App\Services\OutlierCalculator))->agregasi($dinilai->nik, $periode);

        $hasil = HasilPenilaianSoftComp::where('nik', $dinilai->nik)->first();
        $this->assertNotNull($hasil);
        $this->assertSame(5.0, $hasil->kkj_soal);
        $this->assertSame(5.0, $hasil->rerata_soal);
    }

    public function test_nilai_akhir_rata_rata_simpel_lintas_soal_dan_grade_sesuai_band(): void
    {
        $jabatan = $this->buatJabatan();
        $dinilai = User::factory()->create(['akses' => 'user', 'jabatan_id' => $jabatan->id]);
        $penilai1 = User::factory()->create(['akses' => 'user']);
        $periode = now()->year;

        $soal1 = $this->buatSoal(std: 5, jabatanId: $jabatan->id);
        $soal2 = $this->buatSoal(std: 5, jabatanId: $jabatan->id);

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
                    'nourut' => 6 - $bobot,
                ])->id,
                'bobot' => $bobot,
            ]);
        }

        $calc = new SoftKkjScoreCalculator(new \App\Services\OutlierCalculator);
        $calc->agregasi($dinilai->nik, $periode);

        // soal1: 4/5*5=4.0 ; soal2: 3/5*5=3.0 -> nilai_kkj = mean(4.0,3.0) = 3.5 -> band D (<=3.5, MIN_C)
        // MIN_C=3.5 pakai perbandingan '>' ketat, jadi 3.5 PAS TIDAK lolos C -> band D.
        $nilai = $calc->nilaiAkhir($dinilai->nik, $periode);
        $this->assertEqualsWithDelta(3.5, $nilai['nilai_kkj'], 0.001);
        $this->assertSame('D', $nilai['grade']);
        $this->assertEqualsWithDelta(0.56, $nilai['pak_20'], 0.001);
    }

    public function test_nilai_akhir_null_kalau_belum_ada_hasil(): void
    {
        $calc = new SoftKkjScoreCalculator(new \App\Services\OutlierCalculator);
        $this->assertNull($calc->nilaiAkhir('TP99999', now()->year));
    }

    /**
     * Titik batas OutlierCalculator::MIN_PENILAI_UNTUK_TRIM=4 -- di n=4, trimming SUDAH aktif
     * (beda dari n=3 yang selalu rata-rata polos). Sengaja pakai 4 penilai bulat sepakat + 1
     * yang menyimpang tidak ada di sini (itu wilayah OutlierCalculatorTest); di sini cukup
     * pastikan agregasi Soft Comp benar-benar memakai SEMUA 4 nilai dari 4 sesi penilai
     * berbeda (bukan cuma 1 sesi seperti test lain), karena PenilaiSoftComp mendukung s.d. 8
     * slot dan kasus multi-penilai adalah jalur utama modul ini.
     */
    public function test_agregasi_dengan_tepat_4_penilai(): void
    {
        $jabatan = $this->buatJabatan();
        $dinilai = User::factory()->create(['akses' => 'user', 'jabatan_id' => $jabatan->id]);
        $penilai = User::factory()->count(4)->create(['akses' => 'user']);
        $periode = now()->year;
        $soal = $this->buatSoal(std: 4, jabatanId: $jabatan->id);

        PenilaiSoftComp::create([
            'nik' => $dinilai->nik,
            'periode' => $periode,
            'penilai_1' => $penilai[0]->nik,
            'penilai_2' => $penilai[1]->nik,
            'penilai_3' => $penilai[2]->nik,
            'penilai_4' => $penilai[3]->nik,
        ]);

        // 3 penilai sepakat di bobot 3, 1 menyimpang ke 4 -- persis kasus pembeda outlier
        // ±0.5 di OutlierCalculatorTest, tapi di sini diverifikasi lewat jalur agregasi
        // Soft Comp yang sesungguhnya (multi-sesi nyata, bukan array literal).
        foreach ([3, 3, 3, 4] as $i => $bobot) {
            $this->buatSesiSelesai($penilai[$i]->nik, $dinilai->nik, $periode, $soal, $bobot);
        }

        (new SoftKkjScoreCalculator(new \App\Services\OutlierCalculator))->agregasi($dinilai->nik, $periode);

        $hasil = HasilPenilaianSoftComp::where('nik', $dinilai->nik)->first();
        $this->assertNotNull($hasil);
        // rataTanpaOutlier([3,3,3,4]) di n=4 (>=MIN_PENILAI_UNTUK_TRIM): IQR=0 (q1=q3=3),
        // toleransi ±0.5 -> batas [2.5,3.5], nilai 4 dibuang -> rerata = 3.0 (bukan 3.25 polos).
        $this->assertEqualsWithDelta(3.0, $hasil->rerata_soal, 0.001);
        // kkj_soal = rerata/std*5 = 3.0/4*5 = 3.75 (std soal ini = 4, bukan skala jawaban).
        $this->assertEqualsWithDelta(3.75, $hasil->kkj_soal, 0.001);
    }

    /**
     * StandarSoftComp::berlaku() (dipakai agregasi()) memfilter std>0 di level query, jadi
     * soal dengan std=0 tidak pernah masuk hitungan sama sekali -- bukan kkj_soal=0, tapi
     * soal itu di-exclude total dari hasil_penilaian_soft_comp, walau penilai sudah menjawabnya.
     * Ini perilaku yang disengaja (scope berlaku() dipakai di banyak tempat lain untuk aturan
     * yang sama: "std=0 = tidak berlaku utk jabatan ini"), diverifikasi di sini supaya
     * regresi kalau suatu saat scope-nya dilepas dari agregasi() langsung ketahuan.
     */
    public function test_soal_dengan_std_nol_dikecualikan_dari_hasil(): void
    {
        $jabatan = $this->buatJabatan();
        $dinilai = User::factory()->create(['akses' => 'user', 'jabatan_id' => $jabatan->id]);
        $penilai1 = User::factory()->create(['akses' => 'user']);
        $periode = now()->year;

        $soalBerlaku = $this->buatSoal(std: 4, jabatanId: $jabatan->id);
        $soalTidakBerlaku = $this->buatSoal(std: 0, jabatanId: $jabatan->id);

        PenilaiSoftComp::create(['nik' => $dinilai->nik, 'periode' => $periode, 'penilai_1' => $penilai1->nik]);

        $penilaian = PenilaianSoftComp::create([
            'nikpenilai' => $penilai1->nik,
            'nik' => $dinilai->nik,
            'tgl' => now(),
            'status' => 'selesai',
            'periode' => $periode,
            'tersimpan' => 'y',
        ]);

        foreach ([[$soalBerlaku, 4], [$soalTidakBerlaku, 4]] as [$soal, $bobot]) {
            PenilaianDetailSoftComp::create([
                'penilaian_soft_comp_id' => $penilaian->idpenilaian,
                'soal_soft_comp_id' => $soal->id,
                'jawaban_soft_comp_id' => JawabanSoftComp::create([
                    'soal_soft_comp_id' => $soal->id,
                    'jawaban' => 'Opsi',
                    'bobot' => $bobot,
                    'nourut' => 6 - $bobot,
                ])->id,
                'bobot' => $bobot,
            ]);
        }

        (new SoftKkjScoreCalculator(new \App\Services\OutlierCalculator))->agregasi($dinilai->nik, $periode);

        $hasil = HasilPenilaianSoftComp::where('nik', $dinilai->nik)->get();
        $this->assertCount(1, $hasil, 'Hanya soal std>0 yang boleh masuk hasil.');
        $this->assertSame($soalBerlaku->id, $hasil->first()->soal_soft_comp_id);
    }
}
