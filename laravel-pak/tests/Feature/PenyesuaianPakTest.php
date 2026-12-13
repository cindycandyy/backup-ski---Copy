<?php

namespace Tests\Feature;

use App\Models\HasilPenilaianSoftComp;
use App\Models\JawabanHardComp;
use App\Models\JawabanSesiHard;
use App\Models\KpiIndividu;
use App\Models\PenyesuaianPak;
use App\Models\SesiUjianHard;
use App\Models\SoalHardComp;
use App\Models\SoalSoftComp;
use App\Models\TipeHardComp;
use App\Models\TipeSoftComp;
use App\Models\User;
use App\Services\NilaiPakCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenyesuaianPakTest extends TestCase
{
    use RefreshDatabase;

    private function buatKpiAktif(User $karyawan, int $periode, float $persen): void
    {
        KpiIndividu::create([
            'karyawan_id' => $karyawan->nik,
            'nama' => 'KPI Utama',
            'tipe_kpi' => 'Teknis Individu',
            'target' => '100',
            'bobot' => 100,
            'tipe_validitas' => 'DOKUMEN',
            'frekuensi' => 'Yearly',
            'status' => 'aktif',
            'status_approval' => 'aktif',
            'periode' => $periode,
        ])->capaianKuartal()->create([
            'kuartal' => 'Q4',
            'tahun' => $periode,
            'persentase_capaian' => $persen,
        ]);
    }

    private function buatSoftComp(User $karyawan, int $periode, float $nilaiKkj): void
    {
        $tipe = TipeSoftComp::firstOrCreate(['nama' => 'Kompetensi Inti'], ['urutan' => 1]);
        $soal = SoalSoftComp::firstOrCreate(
            ['tipe_soft_comp_id' => $tipe->id, 'kompetensi' => 'Integritas'],
            ['deskripsi' => 'Tes', 'urutan' => 1]
        );
        HasilPenilaianSoftComp::create([
            'nik' => $karyawan->nik,
            'periode' => $periode,
            'soal_soft_comp_id' => $soal->id,
            'rerata_soal' => $nilaiKkj,
            'kkj_soal' => $nilaiKkj,
            'std' => 5,
        ]);
    }

    private function buatHardComp(User $karyawan, int $periode, int $nilai): void
    {
        $tipe = TipeHardComp::firstOrCreate(['nama' => 'Tipe Tes'], ['urutan' => 1]);
        $soal = SoalHardComp::firstOrCreate(
            ['tipe_hard_comp_id' => $tipe->id, 'no_soal' => 1],
            ['soal' => 'Q', 'aktif' => true]
        );
        $jawaban = JawabanHardComp::create([
            'soal_hard_comp_id' => $soal->id,
            'jawaban' => 'A',
            'nilai' => $nilai,
            'nourut' => 1,
        ]);
        $sesi = SesiUjianHard::create([
            'nik' => $karyawan->nik,
            'tipe_hard_comp_id' => $tipe->id,
            'periode' => $periode,
            'waktu_mulai' => now(),
            'waktu_akhir' => now()->addMinutes(15),
            'status' => 'disimpan',
        ]);
        JawabanSesiHard::create([
            'sesi_ujian_hard_id' => $sesi->id,
            'soal_hard_comp_id' => $soal->id,
            'jawaban_hard_comp_id' => $jawaban->id,
            'nilai' => $nilai,
        ]);
    }

    public function test_simpan_penyesuaian_valid_clamp_dan_perubahan_kategori_tanpa_mengubah_nilai_asli(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);

        // Karyawan 1: KPI 100% (2.80) + Soft 4 (0.64) = 3.44 (B) -> +0.25 => 3.69 (A)
        $k1 = User::factory()->create(['akses' => 'user', 'departemen' => 'Produksi', 'jabatan' => 'Staf']);
        $this->buatKpiAktif($k1, $periode, 100);
        $this->buatSoftComp($k1, $periode, 4);

        // Karyawan 2: KPI 100% (2.80) + Soft 4 (0.64) + Hard 100 (0.40) = 3.84 (A) -> +0.30 => clamp 4.00 (A)
        $k2 = User::factory()->create(['akses' => 'user', 'departemen' => 'Produksi', 'jabatan' => 'Staf']);
        $this->buatKpiAktif($k2, $periode, 100);
        $this->buatSoftComp($k2, $periode, 4);
        $this->buatHardComp($k2, $periode, 100);

        // Karyawan 3: KPI 5% (0.14) -> -0.30 => clamp 0.00 (D)
        $k3 = User::factory()->create(['akses' => 'user', 'departemen' => 'Produksi', 'jabatan' => 'Staf']);
        $this->buatKpiAktif($k3, $periode, 5);

        $response = $this->actingAs($admin)->postJson(route('laporan.nilai-pak.penyesuaian'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $k1->nik, 'nilai' => 0.25, 'alasan' => 'Kontribusi proyek lintas departemen'],
                ['nik' => $k2->nik, 'nilai' => 0.30, 'alasan' => 'Pencapaian inovasi melebihi target'],
                ['nik' => $k3->nik, 'nilai' => -0.30, 'alasan' => 'Penyesuaian kalibrasi sebaran departemen'],
            ],
        ]);

        $response->assertOk()->assertJson(['pesan' => 'berhasil']);

        $this->assertDatabaseHas('penyesuaian_pak', [
            'nik' => $k1->nik,
            'periode' => $periode,
            'nilai' => 0.25,
            'alasan' => 'Kontribusi proyek lintas departemen',
            'diubah_oleh' => $admin->nik,
        ]);

        $rekapRes = $this->actingAs($admin)
            ->getJson(route('laporan.nilai-pak.data', ['periode' => $periode, 'departemen' => 'Produksi']))
            ->assertOk();

        $byNik = collect($rekapRes->json('data'))->keyBy('nik');

        // K1: asli 3.44 (B) tetap utuh, akhir 3.69 (A)
        $this->assertEqualsWithDelta(3.44, $byNik[$k1->nik]['nilai_pak'], 0.001);
        $this->assertSame('B', $byNik[$k1->nik]['kategori']['huruf']);
        $this->assertEqualsWithDelta(0.25, $byNik[$k1->nik]['penyesuaian'], 0.001);
        $this->assertSame('Kontribusi proyek lintas departemen', $byNik[$k1->nik]['alasan_penyesuaian']);
        $this->assertEqualsWithDelta(3.69, $byNik[$k1->nik]['nilai_akhir'], 0.001);
        $this->assertSame('A', $byNik[$k1->nik]['kategori_akhir']['huruf']);

        // K2: asli 3.84 (A) tetap utuh, akhir clamp 4.00 (A)
        $this->assertEqualsWithDelta(3.84, $byNik[$k2->nik]['nilai_pak'], 0.001);
        $this->assertSame('A', $byNik[$k2->nik]['kategori']['huruf']);
        $this->assertEqualsWithDelta(4.00, $byNik[$k2->nik]['nilai_akhir'], 0.001);
        $this->assertSame('A', $byNik[$k2->nik]['kategori_akhir']['huruf']);

        // K3: asli 0.14 (D) tetap utuh, akhir clamp 0.00 (D)
        $this->assertEqualsWithDelta(0.14, $byNik[$k3->nik]['nilai_pak'], 0.001);
        $this->assertSame('D', $byNik[$k3->nik]['kategori']['huruf']);
        $this->assertEqualsWithDelta(0.00, $byNik[$k3->nik]['nilai_akhir'], 0.001);
        $this->assertSame('D', $byNik[$k3->nik]['kategori_akhir']['huruf']);

        // Cek juga hitungSatuKaryawan tanpa parameter ke-3 (tetap baca penyesuaian) & tidak ubah kunci lama
        $satu = app(NilaiPakCalculator::class)->hitungSatuKaryawan($k1->nik, $periode);
        $this->assertEqualsWithDelta(3.44, $satu['nilai_pak'], 0.001);
        $this->assertSame('B', $satu['kategori']['huruf']);
        $this->assertEqualsWithDelta(3.69, $satu['nilai_akhir'], 0.001);
        $this->assertSame('A', $satu['kategori_akhir']['huruf']);
    }

    public function test_nilai_nol_menghapus_baris_penyesuaian(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $karyawan = User::factory()->create(['akses' => 'user', 'departemen' => 'Riset']);
        $this->buatKpiAktif($karyawan, $periode, 90);

        PenyesuaianPak::create([
            'nik' => $karyawan->nik,
            'periode' => $periode,
            'nilai' => 0.15,
            'alasan' => 'Penyesuaian awal kalibrasi',
            'diubah_oleh' => $admin->nik,
        ]);

        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.penyesuaian'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $karyawan->nik, 'nilai' => 0, 'alasan' => null],
            ],
        ])->assertOk()->assertJson(['pesan' => 'berhasil']);

        $this->assertDatabaseMissing('penyesuaian_pak', [
            'nik' => $karyawan->nik,
            'periode' => $periode,
        ]);

        $hasil = app(NilaiPakCalculator::class)->hitungSatuKaryawan($karyawan->nik, $periode);
        $this->assertSame(0.0, $hasil['penyesuaian']);
        $this->assertNull($hasil['alasan_penyesuaian']);
        $this->assertSame($hasil['nilai_pak'], $hasil['nilai_akhir']);
        $this->assertSame($hasil['kategori']['huruf'], $hasil['kategori_akhir']['huruf']);
    }

    public function test_ditolak_jika_di_luar_batas_penyesuaian(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $karyawan = User::factory()->create(['akses' => 'user']);
        $this->buatKpiAktif($karyawan, $periode, 80);

        foreach ([3.05, -3.05] as $nilaiTidakValid) {
            $this->actingAs($admin)->postJson(route('laporan.nilai-pak.penyesuaian'), [
                'periode' => $periode,
                'data' => [
                    ['nik' => $karyawan->nik, 'nilai' => $nilaiTidakValid, 'alasan' => 'Alasan cukup panjang'],
                ],
            ])->assertStatus(422)
                ->assertJsonPath('pesan', 'gagal')
                ->assertJsonStructure(['pesan', 'error']);
        }

        $this->assertDatabaseCount('penyesuaian_pak', 0);
    }

    public function test_ditolak_jika_bukan_kelipatan_nol_koma_nol_lima(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $karyawan = User::factory()->create(['akses' => 'user']);
        $this->buatKpiAktif($karyawan, $periode, 80);

        foreach ([0.07, -0.12, 0.01] as $nilaiTidakValid) {
            $this->actingAs($admin)->postJson(route('laporan.nilai-pak.penyesuaian'), [
                'periode' => $periode,
                'data' => [
                    ['nik' => $karyawan->nik, 'nilai' => $nilaiTidakValid, 'alasan' => 'Alasan cukup panjang'],
                ],
            ])->assertStatus(422)
                ->assertJsonPath('pesan', 'gagal')
                ->assertJsonStructure(['pesan', 'error']);
        }

        $this->assertDatabaseCount('penyesuaian_pak', 0);
    }

    public function test_ditolak_jika_alasan_kosong_atau_kurang_dari_lima_karakter_saat_nilai_bukan_nol(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $karyawan = User::factory()->create(['akses' => 'user']);
        $this->buatKpiAktif($karyawan, $periode, 80);

        foreach ([null, '', '   ', 'abcd'] as $alasanTidakValid) {
            $this->actingAs($admin)->postJson(route('laporan.nilai-pak.penyesuaian'), [
                'periode' => $periode,
                'data' => [
                    ['nik' => $karyawan->nik, 'nilai' => 0.10, 'alasan' => $alasanTidakValid],
                ],
            ])->assertStatus(422)
                ->assertJsonPath('pesan', 'gagal')
                ->assertJsonStructure(['pesan', 'error']);
        }

        $this->assertDatabaseCount('penyesuaian_pak', 0);
    }

    public function test_ditolak_jika_karyawan_nilai_pak_masih_null_belum_final(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $karyawan = User::factory()->create(['akses' => 'user']);

        // KPI sudah disubmit tapi belum aktif -> nilai_pak = null
        KpiIndividu::create([
            'karyawan_id' => $karyawan->nik,
            'nama' => 'KPI Pending',
            'tipe_kpi' => 'Teknis Individu',
            'bobot' => 100,
            'tipe_validitas' => 'DOKUMEN',
            'frekuensi' => 'Yearly',
            'status' => 'aktif',
            'status_approval' => 'menunggu_atasan',
            'periode' => $periode,
        ]);

        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.penyesuaian'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $karyawan->nik, 'nilai' => 0.10, 'alasan' => 'Penyesuaian untuk karyawan belum final'],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('pesan', 'gagal')
            ->assertJsonStructure(['pesan', 'error']);

        $this->assertDatabaseCount('penyesuaian_pak', 0);
    }

    public function test_ditolak_untuk_non_admin_dan_nik_tidak_valid(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $nonAdmin = User::factory()->create(['akses' => 'user']);
        $nonAktif = User::factory()->create(['akses' => 'user', 'aktif' => false]);
        $this->buatKpiAktif($nonAdmin, $periode, 80);

        // Non-admin akses endpoint -> 403
        $this->actingAs($nonAdmin)->postJson(route('laporan.nilai-pak.penyesuaian'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $nonAdmin->nik, 'nilai' => 0.10, 'alasan' => 'Coba akses non-admin'],
            ],
        ])->assertStatus(403);

        // Target NIK adalah admin -> 422
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.penyesuaian'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $admin->nik, 'nilai' => 0.10, 'alasan' => 'Target akun admin'],
            ],
        ])->assertStatus(422)->assertJsonPath('pesan', 'gagal');

        // Target NIK adalah karyawan non-aktif -> 422
        $this->actingAs($admin)->postJson(route('laporan.nilai-pak.penyesuaian'), [
            'periode' => $periode,
            'data' => [
                ['nik' => $nonAktif->nik, 'nilai' => 0.10, 'alasan' => 'Target akun non-aktif'],
            ],
        ])->assertStatus(422)->assertJsonPath('pesan', 'gagal');
    }
}
