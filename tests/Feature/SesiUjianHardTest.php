<?php

namespace Tests\Feature;

use App\Models\JawabanHardComp;
use App\Models\SesiUjianHard;
use App\Models\SoalHardComp;
use App\Models\TipeHardComp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SesiUjianHardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse(now()->toDateString().' 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatSetSoal(): array
    {
        $tipe = TipeHardComp::create(['nama' => 'Tipe Tes', 'urutan' => 1]);
        $soal = SoalHardComp::create(['tipe_hard_comp_id' => $tipe->id, 'no_soal' => 1, 'soal' => 'Pertanyaan?', 'aktif' => true]);
        $benar = JawabanHardComp::create(['soal_hard_comp_id' => $soal->id, 'jawaban' => 'Benar', 'nilai' => 5, 'nourut' => 1]);
        JawabanHardComp::create(['soal_hard_comp_id' => $soal->id, 'jawaban' => 'Salah', 'nilai' => 0, 'nourut' => 2]);

        return [$tipe, $soal, $benar];
    }

    public function test_mulai_sesi_gagal_kalau_set_soal_kosong(): void
    {
        $tipe = TipeHardComp::create(['nama' => 'Tipe Kosong', 'urutan' => 1]);
        $karyawan = User::factory()->create(['akses' => 'user']);

        $this->actingAs($karyawan)->postJson('/ujian-hard-comp/mulai', [
            'tipe_hard_comp_id' => $tipe->id,
        ])->assertStatus(422);
    }

    public function test_alur_lengkap_mulai_jawab_submit_final(): void
    {
        [$tipe, $soal, $benar] = $this->buatSetSoal();
        $karyawan = User::factory()->create(['akses' => 'user']);

        $mulai = $this->actingAs($karyawan)->postJson('/ujian-hard-comp/mulai', [
            'tipe_hard_comp_id' => $tipe->id,
        ])->assertOk();

        $sesiId = $mulai->json('sesi_id');

        // mulai 2x tidak duplikat sesi (firstOrCreate)
        $this->actingAs($karyawan)->postJson('/ujian-hard-comp/mulai', [
            'tipe_hard_comp_id' => $tipe->id,
        ])->assertOk();
        $this->assertSame(1, SesiUjianHard::where('nik', $karyawan->nik)->count());

        // karyawan lain tidak boleh akses sesi ini
        $karyawanLain = User::factory()->create(['akses' => 'user']);
        $this->actingAs($karyawanLain)->getJson("/ujian-hard-comp/{$sesiId}/soal")->assertStatus(403);

        $this->actingAs($karyawan)->postJson("/ujian-hard-comp/{$sesiId}/jawaban", [
            'soal_hard_comp_id' => $soal->id, 'jawaban_hard_comp_id' => $benar->id,
        ])->assertOk();

        $this->actingAs($karyawan)->postJson("/ujian-hard-comp/{$sesiId}/submit")->assertOk();

        $this->assertSame('disimpan', SesiUjianHard::find($sesiId)->status);

        // submit 2x ditolak, edit jawaban setelah final ditolak
        $this->actingAs($karyawan)->postJson("/ujian-hard-comp/{$sesiId}/submit")->assertStatus(422);
        $this->actingAs($karyawan)->postJson("/ujian-hard-comp/{$sesiId}/jawaban", [
            'soal_hard_comp_id' => $soal->id, 'jawaban_hard_comp_id' => $benar->id,
        ])->assertStatus(422);
    }

    public function test_simpan_jawaban_ditolak_setelah_waktu_habis(): void
    {
        [$tipe, $soal, $benar] = $this->buatSetSoal();
        $karyawan = User::factory()->create(['akses' => 'user']);

        $sesi = SesiUjianHard::create([
            'nik' => $karyawan->nik,
            'tipe_hard_comp_id' => $tipe->id,
            'periode' => now()->year,
            'waktu_mulai' => now()->subMinutes(20),
            'waktu_akhir' => now()->subMinutes(5),
            'status' => 'proses',
        ]);

        $this->actingAs($karyawan)->postJson("/ujian-hard-comp/{$sesi->id}/jawaban", [
            'soal_hard_comp_id' => $soal->id, 'jawaban_hard_comp_id' => $benar->id,
        ])->assertStatus(422);
    }
}
