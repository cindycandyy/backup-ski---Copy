<?php

namespace Tests\Feature;

use App\Models\HasilPenilaianSoftComp;
use App\Models\JawabanHardComp;
use App\Models\JawabanSesiHard;
use App\Models\KpiIndividu;
use App\Models\SesiUjianHard;
use App\Models\SoalHardComp;
use App\Models\SoalSoftComp;
use App\Models\TipeHardComp;
use App\Models\TipeSoftComp;
use App\Models\User;
use App\Services\NilaiPakCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NilaiPakCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_hitung_satu_karyawan_menggabungkan_kpi_soft_hard_dengan_bobot_benar(): void
    {
        $periode = now()->year;
        $karyawan = User::factory()->create(['akses' => 'user']);

        // KPI: 1 baris bobot 100, capaian Q4 100% (frekuensi Yearly cuma wajib Q4) -> total_pencapaian=100, total_bobot=100 -> 100%
        KpiIndividu::create([
            'karyawan_id' => $karyawan->nik, 'nama' => 'KPI', 'tipe_kpi' => 'Teknis Individu',
            'target' => '100', 'bobot' => 100, 'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly',
            'status' => 'aktif', 'status_approval' => 'aktif', 'periode' => $periode,
        ])->capaianKuartal()->create(['kuartal' => 'Q4', 'tahun' => $periode, 'persentase_capaian' => 100]);

        // Soft Comp: nilai_kkj 4 dari skala 0-5 -> skala4 = 4/5*4 = 3.2 -> kontribusi 3.2*0.2 = 0.64
        $tipeSoft = TipeSoftComp::create(['nama' => 'Kompetensi Inti', 'urutan' => 1]);
        $soalSoft = SoalSoftComp::create(['tipe_soft_comp_id' => $tipeSoft->id, 'kompetensi' => 'Integritas', 'deskripsi' => 'Tes', 'urutan' => 1]);
        HasilPenilaianSoftComp::create(['nik' => $karyawan->nik, 'periode' => $periode, 'soal_soft_comp_id' => $soalSoft->id, 'rerata_soal' => 4, 'kkj_soal' => 4, 'std' => 5]);

        // Hard Comp: 1 sesi disimpan, total_nilai 100 -> nilai_kkj = min(4, 100/100*4) = 4 -> kontribusi 4*0.1 = 0.4
        $tipe = TipeHardComp::create(['nama' => 'Tipe Tes', 'urutan' => 1]);
        $soal = SoalHardComp::create(['tipe_hard_comp_id' => $tipe->id, 'no_soal' => 1, 'soal' => 'Q', 'aktif' => true]);
        $jawaban = JawabanHardComp::create(['soal_hard_comp_id' => $soal->id, 'jawaban' => 'A', 'nilai' => 100, 'nourut' => 1]);
        $sesi = SesiUjianHard::create([
            'nik' => $karyawan->nik, 'tipe_hard_comp_id' => $tipe->id, 'periode' => $periode,
            'waktu_mulai' => now(), 'waktu_akhir' => now()->addMinutes(15), 'status' => 'disimpan',
        ]);
        JawabanSesiHard::create(['sesi_ujian_hard_id' => $sesi->id, 'soal_hard_comp_id' => $soal->id, 'jawaban_hard_comp_id' => $jawaban->id, 'nilai' => 100]);

        $calculator = app(NilaiPakCalculator::class);
        $hasil = $calculator->hitungSatuKaryawan($karyawan->nik, $periode);

        $this->assertSame(100.0, $hasil['kpi_persen']);
        $this->assertEqualsWithDelta(4.0, $hasil['kpi_skala4'], 0.01);
        $this->assertEqualsWithDelta(2.8, $hasil['kpi_kontribusi'], 0.01); // 4 * 0.7

        $this->assertSame(4.0, $hasil['soft_nilai_kkj']);
        $this->assertEqualsWithDelta(3.2, $hasil['soft_skala4'], 0.01); // 4/5*4
        $this->assertEqualsWithDelta(0.64, $hasil['soft_kontribusi'], 0.01); // 3.2 * 0.2

        $this->assertEqualsWithDelta(4.0, $hasil['hard_nilai_kkj'], 0.01);
        $this->assertEqualsWithDelta(0.4, $hasil['hard_kontribusi'], 0.01); // 4 * 0.1

        // Nilai PAK = 2.8 + 0.64 + 0.4 = 3.84
        $this->assertEqualsWithDelta(3.84, $hasil['nilai_pak'], 0.01);
        $this->assertSame('A', $hasil['kategori']['huruf']);
    }

    public function test_karyawan_tanpa_data_komponen_apapun_nilai_pak_nol(): void
    {
        $karyawan = User::factory()->create(['akses' => 'user']);

        $hasil = app(NilaiPakCalculator::class)->hitungSatuKaryawan($karyawan->nik, now()->year);

        $this->assertNull($hasil['kpi_persen']);
        $this->assertNull($hasil['soft_nilai_kkj']);
        $this->assertNull($hasil['hard_nilai_kkj']);
        $this->assertSame(0.0, $hasil['nilai_pak']);
        $this->assertSame('D', $hasil['kategori']['huruf']);
    }

    /**
     * Beda dari test_karyawan_tanpa_data_komponen_apapun_nilai_pak_nol() -- di sini karyawan
     * SUDAH submit KPI (ada usaha), cuma approval-nya belum selesai. Nilai PAK harus null
     * (belum final), BUKAN 0 -- kalau 0, admin/atasan bisa menahan approval utk sengaja
     * menjatuhkan nilai orang, atau karyawan dirugikan oleh proses yang bukan salahnya.
     */
    public function test_karyawan_punya_kpi_tapi_belum_aktif_nilai_pak_belum_final_bukan_nol(): void
    {
        $karyawan = User::factory()->create(['akses' => 'user']);
        KpiIndividu::create([
            'karyawan_id' => $karyawan->nik, 'nama' => 'KPI', 'tipe_kpi' => 'Teknis Individu',
            'bobot' => 100, 'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly',
            'status' => 'aktif', 'status_approval' => 'menunggu_atasan', 'periode' => now()->year,
        ]);

        $hasil = app(NilaiPakCalculator::class)->hitungSatuKaryawan($karyawan->nik, now()->year);

        $this->assertTrue($hasil['kpi_belum_final']);
        $this->assertNull($hasil['kpi_skala4']);
        $this->assertNull($hasil['kpi_kontribusi']);
        $this->assertNull($hasil['nilai_pak'], 'nilai_pak harus null (belum final), bukan 0 -- KPI-nya ada, cuma belum di-approve');
        $this->assertSame('-', $hasil['kategori']['huruf']);
    }

    public function test_halaman_laporan_nilai_pak_bisa_diakses_admin_ditolak_non_admin(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);
        $user = User::factory()->create(['akses' => 'user']);

        $this->actingAs($admin)->get('/laporan/nilai-pak')->assertOk();
        $this->actingAs($admin)->getJson('/laporan/nilai-pak/data')->assertOk();

        $this->actingAs($user)->get('/laporan/nilai-pak')->assertStatus(403);
    }
}
