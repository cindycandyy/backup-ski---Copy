<?php

namespace Tests\Feature;

use App\Models\Departemen;
use App\Models\HasilPenilaianSoftComp;
use App\Models\Jabatan;
use App\Models\JawabanSoftComp;
use App\Models\PenilaianSoftComp;
use App\Models\PenilaiSoftComp;
use App\Models\SoalSoftComp;
use App\Models\StandarSoftComp;
use App\Models\TipeSoftComp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenilaianSoftCompTest extends TestCase
{
    use RefreshDatabase;

    private function buatJabatan(): Jabatan
    {
        $departemen = Departemen::create(['nama' => 'Departemen Tes']);

        return Jabatan::create(['departemen_id' => $departemen->id, 'kode' => 'JT1', 'nama' => 'Jabatan Tes', 'urutan' => 1]);
    }

    private function buatSoalBerlaku(int $jabatanId): array
    {
        $tipe = TipeSoftComp::create(['nama' => 'Kompetensi Inti', 'urutan' => 1]);
        $soal = SoalSoftComp::create(['tipe_soft_comp_id' => $tipe->id, 'kompetensi' => 'Integritas', 'deskripsi' => 'Tes', 'urutan' => 1]);
        $jawaban = JawabanSoftComp::create(['soal_soft_comp_id' => $soal->id, 'jawaban' => 'Sangat Baik', 'bobot' => 4, 'nourut' => 1]);
        StandarSoftComp::create(['soal_soft_comp_id' => $soal->id, 'jabatan_id' => $jabatanId, 'std' => 4]);

        return [$soal, $jawaban];
    }

    public function test_penilai_tidak_ditugaskan_ditolak_mulai_sesi(): void
    {
        $penilai = User::factory()->create(['akses' => 'user']);
        $dinilai = User::factory()->create(['akses' => 'user']);

        $this->actingAs($penilai)->postJson('/penilaian-soft-comp/mulai', [
            'nik' => $dinilai->nik, 'periode' => now()->year,
        ])->assertStatus(403);
    }

    public function test_tidak_boleh_menilai_diri_sendiri(): void
    {
        $penilai = User::factory()->create(['akses' => 'user']);

        $this->actingAs($penilai)->postJson('/penilaian-soft-comp/mulai', [
            'nik' => $penilai->nik, 'periode' => now()->year,
        ])->assertStatus(422);
    }

    public function test_alur_lengkap_penilai_ditugaskan_submit_final_memicu_agregasi(): void
    {
        $jabatan = $this->buatJabatan();
        [$soal, $jawaban] = $this->buatSoalBerlaku($jabatan->id);

        $penilai = User::factory()->create(['akses' => 'user']);
        $dinilai = User::factory()->create(['akses' => 'user', 'jabatan_id' => $jabatan->id]);
        $periode = now()->year;

        PenilaiSoftComp::create(['nik' => $dinilai->nik, 'periode' => $periode, 'penilai_1' => $penilai->nik]);

        $mulai = $this->actingAs($penilai)->postJson('/penilaian-soft-comp/mulai', [
            'nik' => $dinilai->nik, 'periode' => $periode,
        ])->assertOk();

        $idPenilaian = $mulai->json('idpenilaian');

        // mulai 2x tidak duplikat sesi (firstOrCreate)
        $this->actingAs($penilai)->postJson('/penilaian-soft-comp/mulai', [
            'nik' => $dinilai->nik, 'periode' => $periode,
        ])->assertOk();
        $this->assertSame(1, PenilaianSoftComp::where('nikpenilai', $penilai->nik)->where('nik', $dinilai->nik)->count());

        // penilai lain tidak boleh akses sesi ini
        $penilaiLain = User::factory()->create(['akses' => 'user']);
        $this->actingAs($penilaiLain)->getJson("/penilaian-soft-comp/{$idPenilaian}/soal")->assertStatus(403);

        // submit sebelum semua soal terjawab ditolak
        $this->actingAs($penilai)->postJson("/penilaian-soft-comp/{$idPenilaian}/submit")->assertStatus(422);

        // jawab 1-1 nya soal yang ada
        $this->actingAs($penilai)->postJson("/penilaian-soft-comp/{$idPenilaian}/jawaban", [
            'soal_soft_comp_id' => $soal->id, 'jawaban_soft_comp_id' => $jawaban->id,
        ])->assertOk();

        $this->actingAs($penilai)->postJson("/penilaian-soft-comp/{$idPenilaian}/submit")->assertOk();

        $this->assertSame('y', PenilaianSoftComp::find($idPenilaian)->tersimpan);

        // submit 2x ditolak, edit setelah final ditolak
        $this->actingAs($penilai)->postJson("/penilaian-soft-comp/{$idPenilaian}/submit")->assertStatus(422);
        $this->actingAs($penilai)->postJson("/penilaian-soft-comp/{$idPenilaian}/jawaban", [
            'soal_soft_comp_id' => $soal->id, 'jawaban_soft_comp_id' => $jawaban->id,
        ])->assertStatus(422);
    }

    public function test_penilai_dihapus_admin_setelah_submit_tidak_ikut_agregasi(): void
    {
        $jabatan = $this->buatJabatan();
        [$soal, $jawabanTinggi] = $this->buatSoalBerlaku($jabatan->id);
        $jawabanRendah = JawabanSoftComp::create([
            'soal_soft_comp_id' => $soal->id,
            'jawaban' => 'Kurang',
            'bobot' => 2,
            'nourut' => 2,
        ]);

        $admin = User::factory()->admin()->create();
        $penilai1 = User::factory()->create(['akses' => 'user']);
        $penilai2 = User::factory()->create(['akses' => 'user']);
        $dinilai = User::factory()->create(['akses' => 'user', 'jabatan_id' => $jabatan->id]);
        $periode = now()->year;

        $assignment = PenilaiSoftComp::create([
            'nik' => $dinilai->nik,
            'periode' => $periode,
            'penilai_1' => $penilai1->nik,
            'penilai_2' => $penilai2->nik,
        ]);

        foreach ([[$penilai1, $jawabanTinggi], [$penilai2, $jawabanRendah]] as [$penilai, $jawaban]) {
            $id = $this->actingAs($penilai)->postJson('/penilaian-soft-comp/mulai', [
                'nik' => $dinilai->nik, 'periode' => $periode,
            ])->assertOk()->json('idpenilaian');

            $this->actingAs($penilai)->postJson("/penilaian-soft-comp/{$id}/jawaban", [
                'soal_soft_comp_id' => $soal->id, 'jawaban_soft_comp_id' => $jawaban->id,
            ])->assertOk();

            $this->actingAs($penilai)->postJson("/penilaian-soft-comp/{$id}/submit")->assertOk();
        }

        $this->assertEqualsWithDelta(3.0, HasilPenilaianSoftComp::where('nik', $dinilai->nik)->where('periode', $periode)->first()->rerata_soal, 0.001);

        $this->actingAs($admin)->putJson("/master-data/penilai-soft-comp/{$assignment->id}", [
            'nik' => $dinilai->nik,
            'periode' => (string) $periode,
            'penilai_1' => $penilai1->nik,
            'penilai_2' => null,
        ])->assertOk();

        $this->assertEqualsWithDelta(4.0, HasilPenilaianSoftComp::where('nik', $dinilai->nik)->where('periode', $periode)->first()->rerata_soal, 0.001);
    }
}
