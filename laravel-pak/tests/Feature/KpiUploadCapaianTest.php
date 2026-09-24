<?php

namespace Tests\Feature;

use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\User;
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

    private function buatKpi(User $user, int $tahun): KpiIndividu
    {
        return KpiIndividu::create([
            'karyawan_id' => $user->nik, 'nama' => 'KPI Tes', 'tipe_kpi' => 'Teknis Individu',
            'target' => '100', 'bobot' => 50, 'tipe_validitas' => 'DOKUMEN', 'frekuensi' => 'Yearly',
            'status' => 'aktif', 'status_approval' => 'aktif', 'periode' => $tahun,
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

        $capaian = KpiCapaianKuartal::where('kpi_individu_id', $kpi->id)->where('kuartal', 'Q1')->first();
        $this->assertNotNull($capaian);
        $this->assertSame('menunggu_atasan_1', $capaian->status_penilaian);
        $this->assertCount(1, $capaian->dokumen);
        Storage::disk('public')->assertExists('fileKpiIndividu/'.$capaian->dokumen->first()->nama_file);
    }

    public function test_upload_ulang_mengganti_dokumen_lama_bukan_menumpuk(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, now()->year);

        $this->actingAs($user)->post('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 50, 'klaim_skor' => 2,
            'dokumen_pendukung' => [$this->pdfPalsu('lama.pdf')],
        ], ['Accept' => 'application/json'])->assertOk();

        $capaianAwal = KpiCapaianKuartal::where('kpi_individu_id', $kpi->id)->where('kuartal', 'Q1')->first();
        $idDokumenLama = $capaianAwal->dokumen->first()->id;

        // submit ulang dgn dokumen baru -- dokumen lama harus diganti, bukan ditumpuk
        $this->actingAs($user)->post('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 90, 'klaim_skor' => 4,
            'dokumen_pendukung' => [$this->pdfPalsu('baru.pdf')],
        ], ['Accept' => 'application/json'])->assertOk();

        $capaianUlang = KpiCapaianKuartal::where('kpi_individu_id', $kpi->id)->where('kuartal', 'Q1')->first();

        $this->assertSame($capaianAwal->id, $capaianUlang->id, 'harus updateOrCreate baris yang sama, bukan baris baru');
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

        $capaian = KpiCapaianKuartal::where('kpi_individu_id', $kpi->id)->where('kuartal', 'Q1')->first();
        $this->assertSame('menunggu_atasan_1', $capaian->status_penilaian);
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

    public function test_hapus_dokumen_capaian_yang_masih_bisa_diedit(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, now()->year);

        $this->actingAs($user)->post('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 80, 'klaim_skor' => 3,
            'dokumen_pendukung' => [$this->pdfPalsu('evidence.pdf')],
        ], ['Accept' => 'application/json'])->assertOk();

        $capaian = KpiCapaianKuartal::where('kpi_individu_id', $kpi->id)->first();
        $dokumen = $capaian->dokumen->first();

        $this->actingAs($user)->deleteJson('/kpi-individu/capaian/dokumen/'.$dokumen->id)
            ->assertOk()
            ->assertJson(['pesan' => 'berhasil']);

        Storage::disk('public')->assertMissing('fileKpiIndividu/'.$dokumen->nama_file);
        $this->assertModelMissing($dokumen);
    }

    public function test_hapus_dokumen_capaian_yang_sudah_dinilai_ditolak(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($user, now()->year);

        $this->actingAs($user)->post('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 80, 'klaim_skor' => 3,
            'dokumen_pendukung' => [$this->pdfPalsu('evidence.pdf')],
        ], ['Accept' => 'application/json'])->assertOk();

        $capaian = KpiCapaianKuartal::where('kpi_individu_id', $kpi->id)->first();
        $capaian->update(['status_penilaian' => 'menunggu_atasan_2']);
        $dokumen = $capaian->dokumen->first();

        $this->actingAs($user)->deleteJson('/kpi-individu/capaian/dokumen/'.$dokumen->id)
            ->assertStatus(422);

        Storage::disk('public')->assertExists('fileKpiIndividu/'.$dokumen->nama_file);
        $this->assertModelExists($dokumen);
    }

    public function test_hapus_dokumen_capaian_bukan_milik_sendiri_ditolak(): void
    {
        Storage::fake('public');
        $pemilik = User::factory()->create(['akses' => 'user']);
        $penyerang = User::factory()->create(['akses' => 'user']);
        $kpi = $this->buatKpi($pemilik, now()->year);

        $this->actingAs($pemilik)->post('/kpi-individu/capaian', [
            'kpi_individu_id' => $kpi->id, 'kuartal' => 'Q1', 'tahun' => now()->year,
            'persentase_capaian' => 80, 'klaim_skor' => 3,
            'dokumen_pendukung' => [$this->pdfPalsu('evidence.pdf')],
        ], ['Accept' => 'application/json'])->assertOk();

        $dokumen = KpiCapaianKuartal::where('kpi_individu_id', $kpi->id)->first()->dokumen->first();

        $this->actingAs($penyerang)->deleteJson('/kpi-individu/capaian/dokumen/'.$dokumen->id)
            ->assertStatus(404);
    }
}
