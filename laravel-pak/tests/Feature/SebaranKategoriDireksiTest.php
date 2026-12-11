<?php

namespace Tests\Feature;

use App\Models\HasilPenilaianSoftComp;
use App\Models\JustifikasiDibuka;
use App\Models\KpiIndividu;
use App\Models\PenyesuaianPak;
use App\Models\SoalSoftComp;
use App\Models\TipeSoftComp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SebaranKategoriDireksiTest extends TestCase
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

    private function buatSoftComp(User $karyawan, int $periode, float $nilaiKkj, SoalSoftComp $soal): void
    {
        HasilPenilaianSoftComp::create([
            'nik' => $karyawan->nik,
            'periode' => $periode,
            'soal_soft_comp_id' => $soal->id,
            'rerata_soal' => $nilaiKkj,
            'kkj_soal' => $nilaiKkj,
            'std' => 5,
        ]);
    }

    public function test_otorisasi_endpoint_sebaran_hanya_direksi_dan_admin(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $direksi = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Direktur Utama',
            'departemen' => 'Direksi',
        ]);
        $svp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $vp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'VP Keuangan',
            'departemen' => 'Keuangan',
        ]);
        $staf = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);
        $userJabatanDirektur = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Direktur Pemasaran',
            'departemen' => 'Direksi',
        ]);

        // Direksi boleh akses meski tugas justifikasi pimpinan belum dibuka admin
        $this->actingAs($direksi)
            ->getJson(route('justifikasi.direksi.sebaran', ['periode' => $periode]))
            ->assertOk()
            ->assertJsonPath('pesan', 'berhasil')
            ->assertJsonPath('periode', $periode);

        // Admin juga boleh akses
        $this->actingAs($admin)
            ->getJson(route('justifikasi.direksi.sebaran', ['periode' => $periode]))
            ->assertOk()
            ->assertJsonPath('pesan', 'berhasil');

        // SVP, VP, user biasa, dan user non-atasan ditolak 403
        foreach ([$svp, $vp, $staf, $userJabatanDirektur] as $terlarang) {
            $this->actingAs($terlarang)
                ->getJson(route('justifikasi.direksi.sebaran', ['periode' => $periode]))
                ->assertStatus(403);
        }
    }

    public function test_sebaran_cakupan_perusahaan_dan_departemen_memakai_nilai_akhir(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin', 'departemen' => 'Produksi']);
        $dirut = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Direktur Utama',
            'departemen' => 'Direksi',
        ]);

        $tipeSoft = TipeSoftComp::create(['nama' => 'Kompetensi Inti', 'urutan' => 1]);
        $soalSoft = SoalSoftComp::create([
            'tipe_soft_comp_id' => $tipeSoft->id,
            'kompetensi' => 'Integritas',
            'deskripsi' => 'Tes',
            'urutan' => 1,
        ]);

        // Departemen Produksi:
        // 1) Nilai asli = 2.80 (KPI 100%) + 0.64 (Soft 4) = 3.44 (B)
        //    Penyesuaian +0.20 -> Nilai akhir = 3.64 (A)
        $prodBkeA = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);
        $this->buatKpiAktif($prodBkeA, $periode, 100);
        $this->buatSoftComp($prodBkeA, $periode, 4, $soalSoft);
        PenyesuaianPak::create([
            'nik' => $prodBkeA->nik,
            'periode' => $periode,
            'nilai' => 0.20,
            'alasan' => 'Kontribusi proyek peningkatan output',
            'diubah_oleh' => $admin->nik,
        ]);

        // 2) Nilai asli = 2.24 (KPI 80%) + 0.64 (Soft 4) = 2.88 (C)
        //    Penyesuaian -0.15 -> Nilai akhir = 2.73 (D)
        $prodCkeD = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);
        $this->buatKpiAktif($prodCkeD, $periode, 80);
        $this->buatSoftComp($prodCkeD, $periode, 4, $soalSoft);
        PenyesuaianPak::create([
            'nik' => $prodCkeD->nik,
            'periode' => $periode,
            'nilai' => -0.15,
            'alasan' => 'Kalibrasi target departemen produksi',
            'diubah_oleh' => $dirut->nik,
        ]);

        // 3) Belum final: KPI disubmit tapi belum aktif (menunggu_atasan)
        $prodBelumFinal = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
        ]);
        KpiIndividu::create([
            'karyawan_id' => $prodBelumFinal->nik,
            'nama' => 'KPI Pending',
            'tipe_kpi' => 'Teknis Individu',
            'bobot' => 100,
            'tipe_validitas' => 'DOKUMEN',
            'frekuensi' => 'Yearly',
            'status' => 'aktif',
            'status_approval' => 'menunggu_atasan',
            'periode' => $periode,
        ]);

        // 4) Non-aktif: tidak boleh ikut terhitung sama sekali
        $prodNonAktif = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Produksi',
            'departemen' => 'Produksi',
            'aktif' => false,
        ]);
        $this->buatKpiAktif($prodNonAktif, $periode, 100);
        $this->buatSoftComp($prodNonAktif, $periode, 5, $soalSoft);

        // Departemen Keuangan:
        // 1) Nilai asli = 2.80 (KPI 100%) + 0.48 (Soft 3 -> 2.4*0.2=0.48) = 3.28 (B), tanpa penyesuaian -> B
        $keuB = User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Keuangan',
            'departemen' => 'Keuangan',
        ]);
        $this->buatKpiAktif($keuB, $periode, 100);
        $this->buatSoftComp($keuB, $periode, 3, $soalSoft);

        // 2) Belum ada data nilai sama sekali
        User::factory()->create([
            'akses' => 'user',
            'jabatan' => 'Staf Keuangan',
            'departemen' => 'Keuangan',
        ]);

        // Catatan: $dirut sendiri aktif & non-admin (departemen Direksi) tanpa data nilai -> masuk belum_data = 1
        $res = $this->actingAs($dirut)
            ->getJson(route('justifikasi.direksi.sebaran', ['periode' => $periode]))
            ->assertOk()
            ->assertJsonPath('pesan', 'berhasil')
            ->assertJsonPath('periode', $periode);

        // Cakupan seluruh perusahaan:
        // Asli:  A=0, B=2 (prodBkeA + keuB), C=1 (prodCkeD), D=0
        // Akhir: A=1 (prodBkeA), B=1 (keuB), C=0, D=1 (prodCkeD)
        // Total terhitung = 3; belum_final = 1 (prodBelumFinal); belum_data = 2 (staf Keuangan kosong + dirut)
        $res->assertJsonPath('perusahaan', [
            'asli' => ['A' => 0, 'B' => 2, 'C' => 1, 'D' => 0],
            'akhir' => ['A' => 1, 'B' => 1, 'C' => 0, 'D' => 1],
            'total' => 3,
            'belum_final' => 1,
            'belum_data' => 2,
        ]);

        // Cakupan departemen Produksi:
        $res->assertJsonPath('departemen.Produksi', [
            'asli' => ['A' => 0, 'B' => 1, 'C' => 1, 'D' => 0],
            'akhir' => ['A' => 1, 'B' => 0, 'C' => 0, 'D' => 1],
            'total' => 2,
            'belum_final' => 1,
            'belum_data' => 0,
        ]);

        // Cakupan departemen Keuangan:
        $res->assertJsonPath('departemen.Keuangan', [
            'asli' => ['A' => 0, 'B' => 1, 'C' => 0, 'D' => 0],
            'akhir' => ['A' => 0, 'B' => 1, 'C' => 0, 'D' => 0],
            'total' => 1,
            'belum_final' => 0,
            'belum_data' => 1,
        ]);
    }

    public function test_komponen_sebaran_tampil_untuk_admin_dan_direksi_namun_tidak_di_halaman_svp(): void
    {
        $periode = now()->year;
        $admin = User::factory()->create(['akses' => 'admin']);
        $dirut = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'Direktur Utama',
            'departemen' => 'Direksi',
        ]);
        $svp = User::factory()->create([
            'akses' => 'atasan',
            'jabatan' => 'SVP Produksi',
            'departemen' => 'Produksi',
        ]);

        // Admin melihat kartu Sebaran Kategori di Laporan Nilai PAK
        $this->actingAs($admin)->get(route('laporan.nilai-pak.index'))
            ->assertOk()
            ->assertSee('kartuSebaranKategori')
            ->assertSee('Sebaran Kategori')
            ->assertSee('Seluruh perusahaan');

        // Direksi melihat kartu Sebaran Kategori meski tugas justifikasi pimpinan belum dibuka
        $this->actingAs($dirut)->get(route('justifikasi.direksi.index'))
            ->assertOk()
            ->assertSee('Belum ada tugas justifikasi dari admin')
            ->assertSee('kartuSebaranKategori')
            ->assertSee('Sebaran Kategori');

        // SVP tidak melihat kartu Sebaran Kategori lintas departemen (baik sebelum maupun sesudah dibuka)
        $this->actingAs($svp)->get(route('justifikasi.index'))
            ->assertOk()
            ->assertDontSee('kartuSebaranKategori');

        JustifikasiDibuka::create([
            'jenis' => JustifikasiDibuka::JENIS_STAF,
            'nik_svp' => $svp->nik,
            'periode' => $periode,
            'dibuka_oleh' => $admin->nik,
        ]);

        $this->actingAs($svp)->get(route('justifikasi.index'))
            ->assertOk()
            ->assertDontSee('kartuSebaranKategori');
    }
}
