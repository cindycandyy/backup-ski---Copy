<?php

namespace Tests\Feature;

use App\Models\AtasanKaryawan;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\KpiRiwayatApproval;
use App\Models\User;
use App\Services\KpiScoreCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KpiUploadCapaianTest extends TestCase
{
    use RefreshDatabase;

    /** finfo mendeteksi MIME dari isi file (magic byte), bukan ekstensi -- UploadedFile::fake()
     *  biasa menghasilkan file kosong yg lolos sbg application/x-empty, gagal cek signature. */
    private function pdfPalsu(string $namaFile): UploadedFile
    {
        $path = sys_get_temp_dir().'/'.uniqid('test_pdf_').'.pdf';
        file_put_contents($path, "%PDF-1.4\n%%EOF");

        return new UploadedFile($path, $namaFile, 'application/pdf', null, true);
    }

    private function buatKpi(User $user, int $tahun, array $override = []): KpiIndividu
    {
        return KpiIndividu::create([
            'karyawan_id' => $user->nik, 'nama' => 'KPI Tes', 'tipe_kpi' => 'Teknis Individu',
            'target' => '100', 'bobot' => 50, 'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Quarterly',
            'status' => 'aktif', 'status_approval' => 'aktif', 'periode' => $tahun,
            ...$override,
        ]);
    }

    public function test_upload_capaian_baru_tersimpan_dengan_dokumen(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, now()->year);

        $response = $this->actingAs($user)->post('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id,
            'kuartal' => 'Q1',
            'tahun' => now()->year,
            'persentase_capaian' => 80,
            'klaim_skor' => 3,
            'dokumen_pendukung' => [$this->pdfPalsu('evidence.pdf')],
        ], ['Accept' => 'application/json']);

        $response->assertOk();

        $capaian = KpiCapaianKuartal::withoutGlobalScope('terkirim')->where('kpi_individu_id', $kpi->id)->where('kuartal', 'Q1')->first();
        $this->assertNotNull($capaian);
        $this->assertSame('draft', $capaian->status_penilaian);
        $this->assertCount(1, $capaian->dokumen);
        Storage::disk('public')->assertExists('fileKpiIndividu/'.$capaian->dokumen->first()->nama_file);
    }

    public function test_upload_ulang_dengan_hapus_dokumen_lama_mengganti(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, now()->year);

        $this->actingAs($user)->post('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 50, 'klaim_skor' => 2,
            'dokumen_pendukung' => [$this->pdfPalsu('lama.pdf')],
        ], ['Accept' => 'application/json'])->assertOk();

        $capaianAwal = KpiCapaianKuartal::withoutGlobalScope('terkirim')->where('kpi_individu_id', $kpi->id)->where('kuartal', 'Q1')->first();
        $idDokumenLama = $capaianAwal->dokumen->first()->id;

        // submit ulang dgn dokumen baru + dokumen lama ditandai hapus
        $this->actingAs($user)->post('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 90, 'klaim_skor' => 4,
            'hapus_dokumen' => [$capaianAwal->dokumen->first()->nama_file],
            'dokumen_pendukung' => [$this->pdfPalsu('baru.pdf')],
        ], ['Accept' => 'application/json'])->assertOk();

        $capaianUlang = KpiCapaianKuartal::withoutGlobalScope('terkirim')->where('kpi_individu_id', $kpi->id)->where('kuartal', 'Q1')->first();

        $this->assertSame($capaianAwal->id, $capaianUlang->id, 'harus updateOrCreate baris yang sama, bukan baris baru');
        $this->assertSame('draft', $capaianUlang->status_penilaian);
        $this->assertCount(1, $capaianUlang->dokumen, 'dokumen lama harus diganti, bukan menumpuk');
        $this->assertNotSame($idDokumenLama, $capaianUlang->dokumen->first()->id, 'row dokumen lama harus dihapus & diganti row baru, bukan row yang sama dipertahankan');
        $this->assertSame(90.0, (float) $capaianUlang->persentase_capaian);
    }

    public function test_edit_capaian_yang_sudah_disetujui_ditolak(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, now()->year);

        $capaian = KpiCapaianKuartal::create([
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 90, 'klaim_skor' => 4, 'status_penilaian' => 'disetujui',
            'skor_final' => 4, 'tanggal_upload' => now(), 'diupload_oleh' => $user->nik,
        ]);

        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 50, 'klaim_skor' => 2,
            'dokumen_pendukung' => [$this->pdfPalsu('evidence.pdf')],
        ])->assertStatus(422);

        $this->assertSame('disetujui', $capaian->fresh()->status_penilaian, 'edit yang ditolak tidak boleh mengubah data');
        $this->assertSame(90.0, (float) $capaian->fresh()->persentase_capaian);
    }

    public function test_persen_draft_langsung_tampil_di_bar_tapi_tidak_masuk_skor(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, now()->year);

        KpiCapaianKuartal::create([
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 85, 'klaim_skor' => 3, 'status_penilaian' => 'draft',
            'tanggal_upload' => now(), 'diupload_oleh' => $user->nik,
        ]);

        $baris = collect($this->actingAs($user)->getJson('/kpi-individu/data')->assertOk()->json('data'))->firstWhere('id', $kpi->id);

        $this->assertEquals(85, $baris['capaian']['Q1']);
        $this->assertEquals(0, $baris['kontribusi'], 'draft tidak boleh ikut skor');
    }

    public function test_edit_capaian_yang_dikembalikan_masih_boleh(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, now()->year);

        KpiCapaianKuartal::create([
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 50, 'klaim_skor' => 2, 'status_penilaian' => 'dikembalikan',
            'catatan_pengembalian' => 'revisi', 'tanggal_upload' => now(), 'diupload_oleh' => $user->nik,
        ]);

        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 70, 'klaim_skor' => 3,
            'dokumen_pendukung' => [$this->pdfPalsu('evidence-revisi.pdf')],
        ])->assertOk();

        $capaian = KpiCapaianKuartal::withoutGlobalScope('terkirim')->where('kpi_individu_id', $kpi->id)->where('kuartal', 'Q1')->first();
        $this->assertSame('draft', $capaian->status_penilaian);
        $this->assertSame(70.0, (float) $capaian->persentase_capaian);
    }

    public function test_upload_capaian_kpi_bukan_milik_sendiri_ditolak(): void
    {
        $pemilik = User::factory()->create(['akses' => 'user']);
        $penyerang = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($pemilik, now()->year);

        $this->actingAs($penyerang)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 50, 'klaim_skor' => 2,
            'dokumen_pendukung' => [$this->pdfPalsu('evidence.pdf')],
        ])->assertStatus(404);
    }

    public function test_draft_tidak_terlihat_oleh_skor_maupun_atasan(): void
    {
        Storage::fake('public');
        $tahun = now()->year;
        $user = User::factory()->create(['akses' => 'user']);
        $atasan = User::factory()->create(['akses' => 'atasan']);
        AtasanKaryawan::create(['atasan_nik' => $atasan->nik, 'karyawan_nik' => $user->nik, 'periode' => $tahun]);

        $kpi = $this->buatKpi($user, $tahun, ['frekuensi' => 'Quarterly']);

        $resUpload = $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 80, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('draft.pdf')],
        ])->assertOk();

        $draft = KpiCapaianKuartal::withoutGlobalScope('terkirim')->firstOrFail();

        $this->assertSame(0, KpiCapaianKuartal::count());
        $this->assertSame(0.0, (float) $resUpload->json('total_pencapaian'));
        $this->assertSame(0.0, (float) app(KpiScoreCalculator::class)->hitungTotalKaryawan($user->nik, $tahun)['total_pencapaian']);

        $this->actingAs($atasan)
            ->postJson("/atasan/penilaian/{$draft->id}/nilai", ['skor_final' => 4])
            ->assertNotFound();

        $this->actingAs($atasan)
            ->getJson("/atasan/penilaian/karyawan?periode={$tahun}")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $capaianAtasan = $this->actingAs($atasan)
            ->getJson("/atasan/penilaian/karyawan/{$user->nik}?periode={$tahun}")
            ->assertOk()
            ->json('data.0.capaian');
        $this->assertEmpty($capaianAtasan);
    }

    public function test_kirim_ditolak_jika_belum_semua_kpi_aktif_punya_evidence(): void
    {
        Storage::fake('public');
        $tahun = now()->year;
        $user = User::factory()->create(['akses' => 'user']);
        $kpi1 = $this->buatKpi($user, $tahun, ['nama' => 'KPI Satu', 'frekuensi' => 'Quarterly']);
        $this->buatKpi($user, $tahun, ['nama' => 'KPI Dua', 'frekuensi' => 'Quarterly']);

        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi1->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 80, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('kpi1.pdf')],
        ])->assertOk();

        $this->actingAs($user)->postJson('/kpi-individu/capaian/kirim', [
            'kuartal' => 'Q1', 'tahun' => $tahun,
        ])->assertStatus(422);

        $draft = KpiCapaianKuartal::withoutGlobalScope('terkirim')->where('kpi_individu_id', $kpi1->id)->firstOrFail();
        $this->assertSame('draft', $draft->status_penilaian);
    }

    public function test_kirim_berhasil_setelah_semua_kpi_aktif_disimpan(): void
    {
        Storage::fake('public');
        $tahun = now()->year;
        $user = User::factory()->create(['akses' => 'user']);
        $kpi1 = $this->buatKpi($user, $tahun, ['nama' => 'KPI Satu', 'frekuensi' => 'Quarterly']);
        $kpi2 = $this->buatKpi($user, $tahun, ['nama' => 'KPI Dua', 'frekuensi' => 'Quarterly']);

        foreach ([$kpi1, $kpi2] as $kpi) {
            $this->actingAs($user)->postJson('/kpi-individu/capaian', [
                'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
                'persentase_capaian' => 85, 'klaim_skor' => 4,
                'dokumen_pendukung' => [$this->pdfPalsu("kpi_{$kpi->id}.pdf")],
            ])->assertOk();
        }

        $this->actingAs($user)->postJson('/kpi-individu/capaian/kirim', [
            'kuartal' => 'Q1', 'tahun' => $tahun,
        ])->assertOk();

        $this->assertSame('menunggu_atasan_1', KpiCapaianKuartal::where('kpi_individu_id', $kpi1->id)->where('kuartal', 'Q1')->value('status_penilaian'));
        $this->assertSame('menunggu_atasan_1', KpiCapaianKuartal::where('kpi_individu_id', $kpi2->id)->where('kuartal', 'Q1')->value('status_penilaian'));
    }

    public function test_judul_sub_kpi_berbobot_nol_tidak_menghalangi_kirim(): void
    {
        Storage::fake('public');
        $tahun = now()->year;
        $user = User::factory()->create(['akses' => 'user']);
        $this->buatKpi($user, $tahun, ['nama' => 'Manajemen Risiko', 'bobot' => 0]);
        $sub = $this->buatKpi($user, $tahun, ['nama' => 'a. Identifikasi Risiko', 'induk' => 'Manajemen Risiko']);

        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $sub->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 85, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('sub.pdf')],
        ])->assertOk();

        $this->postJson('/kpi-individu/capaian/kirim', ['kuartal' => 'Q1', 'tahun' => $tahun])->assertOk();
    }

    public function test_setelah_terkirim_tidak_bisa_upload_ulang_maupun_dihapus(): void
    {
        Storage::fake('public');
        $tahun = now()->year;
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, $tahun, ['frekuensi' => 'Quarterly']);

        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 80, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('awal.pdf')],
        ])->assertOk();

        $this->actingAs($user)->postJson('/kpi-individu/capaian/kirim', [
            'kuartal' => 'Q1', 'tahun' => $tahun,
        ])->assertOk();

        $capaian = KpiCapaianKuartal::where('kpi_individu_id', $kpi->id)->where('kuartal', 'Q1')->firstOrFail();

        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 95, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('ulang.pdf')],
        ])->assertStatus(422);

        $this->actingAs($user)->deleteJson("/kpi-individu/capaian/{$capaian->id}")->assertStatus(422);

        $this->assertSame(1, KpiCapaianKuartal::withoutGlobalScope('terkirim')->where('kpi_individu_id', $kpi->id)->count());
    }

    public function test_kpi_yearly_belum_aktif_dan_kpi_wajib_tidak_menghalangi_kirim_q1(): void
    {
        Storage::fake('public');
        $tahun = now()->year;
        $user = User::factory()->create(['akses' => 'user']);

        $kpiQuarterly = $this->buatKpi($user, $tahun, ['nama' => 'KPI Quarterly', 'frekuensi' => 'Quarterly', 'bobot' => 25]);
        $this->buatKpi($user, $tahun, ['nama' => 'KPI Yearly', 'frekuensi' => 'Yearly', 'bobot' => 25]);
        $this->buatKpi($user, $tahun, ['nama' => 'KPI Belum Aktif', 'frekuensi' => 'Quarterly', 'status_approval' => 'menunggu_atasan', 'bobot' => 25]);
        $this->buatKpi($user, $tahun, ['nama' => 'KPI Wajib', 'frekuensi' => 'Quarterly', 'sub' => 'KPI Wajib', 'bobot' => 0]);

        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpiQuarterly->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 80, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('q1.pdf')],
        ])->assertOk();

        $this->actingAs($user)->postJson('/kpi-individu/capaian/kirim', [
            'kuartal' => 'Q1', 'tahun' => $tahun,
        ])->assertOk();

        $this->assertSame('menunggu_atasan_1', KpiCapaianKuartal::where('kpi_individu_id', $kpiQuarterly->id)->where('kuartal', 'Q1')->value('status_penilaian'));
    }

    public function test_item_dikembalikan_disimpan_ulang_dan_dikirim_tanpa_mengubah_baris_lain(): void
    {
        Storage::fake('public');
        $tahun = now()->year;
        $user = User::factory()->create(['akses' => 'user']);

        $kpiRevisi = $this->buatKpi($user, $tahun, ['nama' => 'KPI Revisi', 'frekuensi' => 'Quarterly', 'bobot' => 30]);
        $kpiDisetujui = $this->buatKpi($user, $tahun, ['nama' => 'KPI Disetujui', 'frekuensi' => 'Quarterly', 'bobot' => 30]);
        $kpiKembalianLain = $this->buatKpi($user, $tahun, ['nama' => 'KPI Kembalian Lain', 'frekuensi' => 'Quarterly', 'bobot' => 40]);

        $cRevisi = KpiCapaianKuartal::create([
            'kpi_individu_id' => $kpiRevisi->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 50, 'klaim_skor' => 2, 'status_penilaian' => 'dikembalikan',
            'catatan_pengembalian' => 'Perjelas bukti', 'dikembalikan_oleh' => 'ATASAN01',
            'tanggal_upload' => now(), 'diupload_oleh' => $user->nik,
        ]);
        $cDisetujui = KpiCapaianKuartal::create([
            'kpi_individu_id' => $kpiDisetujui->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 95, 'klaim_skor' => 4, 'status_penilaian' => 'disetujui',
            'skor_final' => 4, 'tanggal_upload' => now(), 'diupload_oleh' => $user->nik,
        ]);
        $cKembalianLain = KpiCapaianKuartal::create([
            'kpi_individu_id' => $kpiKembalianLain->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 40, 'klaim_skor' => 2, 'status_penilaian' => 'dikembalikan',
            'catatan_pengembalian' => 'Menyusul', 'dikembalikan_oleh' => 'ATASAN01',
            'tanggal_upload' => now(), 'diupload_oleh' => $user->nik,
        ]);

        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpiRevisi->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 85, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('revisi.pdf')],
        ])->assertOk();

        $this->assertSame('draft', $cRevisi->fresh()->status_penilaian);
        $this->assertSame('Perjelas bukti', $cRevisi->fresh()->catatan_pengembalian);

        $this->actingAs($user)->postJson('/kpi-individu/capaian/kirim', [
            'kuartal' => 'Q1', 'tahun' => $tahun,
        ])->assertOk();

        $this->assertSame('menunggu_atasan_1', $cRevisi->fresh()->status_penilaian);
        $this->assertNull($cRevisi->fresh()->catatan_pengembalian);
        $this->assertNull($cRevisi->fresh()->dikembalikan_oleh);

        $this->assertSame('disetujui', $cDisetujui->fresh()->status_penilaian);
        $this->assertSame(4, $cDisetujui->fresh()->skor_final);
        $this->assertSame('dikembalikan', $cKembalianLain->fresh()->status_penilaian);
        $this->assertSame('Menyusul', $cKembalianLain->fresh()->catatan_pengembalian);
    }

    public function test_hapus_draft_beserta_aturan_kepemilikan_dan_riwayat(): void
    {
        Storage::fake('public');
        $tahun = now()->year;
        $user = User::factory()->create(['akses' => 'user']);
        $orangLain = User::factory()->create(['akses' => 'user']);
        $atasan = User::factory()->create(['akses' => 'atasan']);
        $kpi = $this->buatKpi($user, $tahun, ['frekuensi' => 'Quarterly']);

        // 1. Hapus draft biasa: baris dan file hilang
        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 75, 'klaim_skor' => 3,
            'dokumen_pendukung' => [$this->pdfPalsu('hapus.pdf')],
        ])->assertOk();

        $draft = KpiCapaianKuartal::withoutGlobalScope('terkirim')->where('kpi_individu_id', $kpi->id)->firstOrFail();
        $namaFile = $draft->dokumen->first()->nama_file;
        Storage::disk('public')->assertExists('fileKpiIndividu/'.$namaFile);

        $this->actingAs($user)->deleteJson("/kpi-individu/capaian/{$draft->id}")->assertOk();
        $this->assertNull(KpiCapaianKuartal::withoutGlobalScope('terkirim')->find($draft->id));
        Storage::disk('public')->assertMissing('fileKpiIndividu/'.$namaFile);

        // 2. Draft milik orang lain -> 404, dan 3. Draft yang punya riwayat -> 422
        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 80, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('riwayat.pdf')],
        ])->assertOk();

        $draft2 = KpiCapaianKuartal::withoutGlobalScope('terkirim')->where('kpi_individu_id', $kpi->id)->firstOrFail();

        $this->actingAs($orangLain)->deleteJson("/kpi-individu/capaian/{$draft2->id}")->assertNotFound();

        KpiRiwayatApproval::create([
            'kpi_capaian_kuartal_id' => $draft2->id,
            'fase' => 'capaian',
            'aksi' => 'kembalikan',
            'tingkat' => 'atasan_1',
            'oleh' => $atasan->nik,
            'catatan' => 'Pernah dikembalikan',
            'created_at' => now(),
        ]);

        $this->actingAs($user)->deleteJson("/kpi-individu/capaian/{$draft2->id}")->assertStatus(422);
        $this->assertNotNull(KpiCapaianKuartal::withoutGlobalScope('terkirim')->find($draft2->id));
    }

    public function test_upload_bulan_pada_kpi_quarterly_dan_q1_pada_kpi_yearly_ditolak(): void
    {
        Storage::fake('public');
        $tahun = now()->year;
        $user = User::factory()->create(['akses' => 'user']);
        $kpiQuarterly = $this->buatKpi($user, $tahun, ['frekuensi' => 'Quarterly']);
        $kpiYearly = $this->buatKpi($user, $tahun, ['frekuensi' => 'Yearly']);

        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpiQuarterly->id, 'kuartal' => 'Q1', 'bulan' => 1, 'tahun' => $tahun,
            'persentase_capaian' => 80, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('quarterly.pdf')],
        ])->assertStatus(422)->assertJson(['pesan' => 'gagal', 'error' => 'KPI ini tidak diisi per bulan.']);

        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpiYearly->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 80, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('yearly.pdf')],
        ])->assertStatus(422)->assertJson(['pesan' => 'gagal', 'error' => 'KPI ini hanya diisi sekali (Tahunan).']);

        $this->assertSame(0, KpiCapaianKuartal::withoutGlobalScope('terkirim')->count());
    }

    public function test_kuartal_terkirim_kosong_saat_draft_dan_terisi_setelah_dikirim(): void
    {
        Storage::fake('public');
        $tahun = now()->year;
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, $tahun, ['frekuensi' => 'Quarterly']);

        $this->actingAs($user)->postJson('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => $tahun,
            'persentase_capaian' => 80, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('q1.pdf')],
        ])->assertOk();

        $sebelumKirim = $this->actingAs($user)
            ->getJson(route('kpi.data', ['periode' => $tahun]))
            ->assertOk()
            ->json('data.0.kuartal_terkirim');
        $this->assertSame([], $sebelumKirim);

        $this->actingAs($user)->postJson('/kpi-individu/capaian/kirim', [
            'kuartal' => 'Q1', 'tahun' => $tahun,
        ])->assertOk();

        $setelahKirim = $this->actingAs($user)
            ->getJson(route('kpi.data', ['periode' => $tahun]))
            ->assertOk()
            ->json('data.0.kuartal_terkirim');
        $this->assertSame(['Q1'], $setelahKirim);
    }

    public function test_revisi_evidence_boleh_tanpa_upload_ulang_dan_file_lama_tetap_dipakai(): void
    {
        Storage::fake('public');
        $tahun = now()->year;
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, $tahun, ['frekuensi' => 'Quarterly']);
        $isi = ['kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => $tahun, 'persentase_capaian' => 80, 'klaim_skor' => 4];

        // belum pernah ada file -> tetap wajib upload
        $this->actingAs($user)->postJson('/kpi-individu/capaian', $isi)->assertStatus(422)->assertJsonValidationErrors('dokumen_pendukung');

        $this->postJson('/kpi-individu/capaian', $isi + ['dokumen_pendukung' => [$this->pdfPalsu('awal.pdf')]])->assertOk();
        $capaian = KpiCapaianKuartal::withoutGlobalScope('terkirim')->firstOrFail();
        $capaian->update(['status_penilaian' => 'dikembalikan', 'catatan_pengembalian' => 'perbaiki']);

        $this->postJson('/kpi-individu/capaian', ['persentase_capaian' => 90] + $isi)->assertOk();

        $capaian->refresh();
        $this->assertSame('draft', $capaian->status_penilaian);
        $this->assertSame(1, $capaian->dokumen()->count());
    }

    public function test_dokumen_lama_bisa_dihapus_satu_satu_dan_ditambah(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, now()->year);
        $kirim = fn (array $tambahan) => $this->actingAs($user)->post('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 50, 'klaim_skor' => 2, ...$tambahan,
        ], ['Accept' => 'application/json']);
        $nama = fn () => KpiCapaianKuartal::withoutGlobalScope('terkirim')->where('kpi_individu_id', $kpi->id)->firstOrFail()->namaFileDokumen();

        $kirim(['dokumen_pendukung' => [$this->pdfPalsu('a.pdf'), $this->pdfPalsu('b.pdf')]])->assertOk();
        [$a, $b] = $nama();

        // upload tanpa menghapus = menambah
        $kirim(['dokumen_pendukung' => [$this->pdfPalsu('c.pdf')]])->assertOk();
        $this->assertCount(3, $nama());

        // hapus satu + tambah satu: file baru tidak memakai nama lama
        $kirim(['hapus_dokumen' => [$b, 'bukan-milik-saya.pdf'], 'dokumen_pendukung' => [$this->pdfPalsu('d.pdf')]])->assertOk();
        $this->assertCount(3, $nama());
        $this->assertNotContains($b, $nama());
        Storage::disk('public')->assertMissing('fileKpiIndividu/'.$b);
        Storage::disk('public')->assertExists('fileKpiIndividu/'.$a);

        // semua dihapus tanpa pengganti -> ditolak, tidak ada yang hilang
        $semua = $nama();
        $kirim(['hapus_dokumen' => $semua])->assertStatus(422);
        $this->assertSame($semua, $nama());
        Storage::disk('public')->assertExists('fileKpiIndividu/'.$a);
    }
}
