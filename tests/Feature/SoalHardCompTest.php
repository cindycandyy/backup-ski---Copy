<?php

namespace Tests\Feature;

use App\Models\JawabanHardComp;
use App\Models\JawabanSesiHard;
use App\Models\SesiUjianHard;
use App\Models\SoalHardComp;
use App\Models\TipeHardComp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoalHardCompTest extends TestCase
{
    use RefreshDatabase;

    public function test_simpan_soal_baru_dengan_jawaban(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);
        $tipe = TipeHardComp::create(['nama' => 'Tipe Tes', 'urutan' => 1]);

        $response = $this->actingAs($admin)->postJson('/hard-comp/master-soal', [
            'tipe_hard_comp_id' => $tipe->id,
            'no_soal' => 1,
            'soal' => 'Pertanyaan pertama?',
            'aktif' => true,
            'jawaban' => [
                ['jawaban' => 'Benar', 'nilai' => 5],
                ['jawaban' => 'Salah', 'nilai' => 0],
            ],
        ]);

        $response->assertOk();
        $soal = SoalHardComp::first();
        $this->assertNotNull($soal);
        $this->assertCount(2, $soal->jawaban);
    }

    public function test_edit_soal_tidak_menggandakan_jawaban(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);
        $tipe = TipeHardComp::create(['nama' => 'Tipe Tes', 'urutan' => 1]);
        $soal = SoalHardComp::create(['tipe_hard_comp_id' => $tipe->id, 'no_soal' => 1, 'soal' => 'Awal', 'aktif' => true]);
        JawabanHardComp::create(['soal_hard_comp_id' => $soal->id, 'jawaban' => 'A', 'nilai' => 5, 'nourut' => 1]);
        JawabanHardComp::create(['soal_hard_comp_id' => $soal->id, 'jawaban' => 'B', 'nilai' => 0, 'nourut' => 2]);

        // edit: cuma 2 opsi lagi tapi teksnya beda -- jumlah baris jawaban harus tetap 2, bukan 4
        $this->actingAs($admin)->putJson("/hard-comp/master-soal/{$soal->id}", [
            'tipe_hard_comp_id' => $tipe->id,
            'no_soal' => 1,
            'soal' => 'Sudah diedit',
            'jawaban' => [
                ['jawaban' => 'A revisi', 'nilai' => 5],
                ['jawaban' => 'B revisi', 'nilai' => 0],
            ],
        ])->assertOk();

        $soal->refresh();
        $this->assertCount(2, $soal->jawaban);
        $this->assertSame('A revisi', $soal->jawaban->first()->jawaban);
    }

    public function test_soal_yang_sudah_dijawab_tidak_bisa_dihapus(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);
        $karyawan = User::factory()->create(['akses' => 'user']);
        $tipe = TipeHardComp::create(['nama' => 'Tipe Tes', 'urutan' => 1]);
        $soal = SoalHardComp::create(['tipe_hard_comp_id' => $tipe->id, 'no_soal' => 1, 'soal' => 'Q', 'aktif' => true]);
        $jawaban = JawabanHardComp::create(['soal_hard_comp_id' => $soal->id, 'jawaban' => 'A', 'nilai' => 5, 'nourut' => 1]);

        $sesi = SesiUjianHard::create([
            'nik' => $karyawan->nik, 'tipe_hard_comp_id' => $tipe->id, 'periode' => now()->year,
            'waktu_mulai' => now(), 'waktu_akhir' => now()->addMinutes(15), 'status' => 'proses',
        ]);
        JawabanSesiHard::create(['sesi_ujian_hard_id' => $sesi->id, 'soal_hard_comp_id' => $soal->id, 'jawaban_hard_comp_id' => $jawaban->id, 'nilai' => 5]);

        $this->actingAs($admin)->deleteJson("/hard-comp/master-soal/{$soal->id}")->assertStatus(422);
        $this->assertNotNull($soal->fresh());
    }

    public function test_tipe_yang_sudah_dipakai_sesi_tidak_bisa_dihapus(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);
        $karyawan = User::factory()->create(['akses' => 'user']);
        $tipe = TipeHardComp::create(['nama' => 'Tipe Tes', 'urutan' => 1]);

        SesiUjianHard::create([
            'nik' => $karyawan->nik, 'tipe_hard_comp_id' => $tipe->id, 'periode' => now()->year,
            'waktu_mulai' => now(), 'waktu_akhir' => now()->addMinutes(15), 'status' => 'proses',
        ]);

        $this->actingAs($admin)->deleteJson("/hard-comp/master-soal/tipe/{$tipe->id}")->assertStatus(422);
        $this->assertNotNull($tipe->fresh());
    }

    public function test_non_admin_ditolak(): void
    {
        $user = User::factory()->create(['akses' => 'user']);

        $this->actingAs($user)->getJson('/hard-comp/master-soal/data')->assertStatus(403);
    }
}
