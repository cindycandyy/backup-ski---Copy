<?php

namespace Tests\Feature;

use App\Models\MenilaiSki;
use App\Models\PenilaianSki;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Approver SKI kembalikan penilaian ke penilai -- alternatif dari verifikasi() saat dianggap perlu revisi. */
class SkiVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_approver_kembalikan_penilaian_reset_tersimpan_dan_wajib_catatan(): void
    {
        $penilai = User::factory()->create(['akses' => 'user']);
        $dinilai = User::factory()->create(['akses' => 'user']);
        $approver = User::factory()->create(['akses' => 'user']);
        $periode = now()->year;

        MenilaiSki::create(['nikmenilai' => $dinilai->nik, 'penilai' => $penilai->nik, 'approver' => $approver->nik, 'periode' => $periode]);

        $penilaian = PenilaianSki::create([
            'nikpenilai' => $penilai->nik,
            'nik' => $dinilai->nik,
            'tgl' => now(),
            'status' => 'selesai',
            'periode' => $periode,
            'quarter' => 'Q1',
            'tersimpan' => 'y',
            'verifikasi' => 'n',
        ]);

        $this->actingAs($approver)
            ->postJson("/ski/verifikasi/{$penilaian->idpenilaian}/kembalikan", [])
            ->assertStatus(422);

        $this->actingAs($approver)
            ->postJson("/ski/verifikasi/{$penilaian->idpenilaian}/kembalikan", ['catatan_pengembalian' => 'Perlu ditinjau ulang'])
            ->assertOk();

        $penilaian->refresh();
        $this->assertSame('n', $penilaian->tersimpan);
        $this->assertSame('proses', $penilaian->status);
        $this->assertSame('Perlu ditinjau ulang', $penilaian->catatan_pengembalian);
        $this->assertSame($approver->nik, $penilaian->dikembalikan_oleh);
    }

    public function test_bukan_approver_tidak_bisa_kembalikan(): void
    {
        $penilai = User::factory()->create(['akses' => 'user']);
        $dinilai = User::factory()->create(['akses' => 'user']);
        $approver = User::factory()->create(['akses' => 'user']);
        $orangLain = User::factory()->create(['akses' => 'user']);
        $periode = now()->year;

        MenilaiSki::create(['nikmenilai' => $dinilai->nik, 'penilai' => $penilai->nik, 'approver' => $approver->nik, 'periode' => $periode]);

        $penilaian = PenilaianSki::create([
            'nikpenilai' => $penilai->nik,
            'nik' => $dinilai->nik,
            'tgl' => now(),
            'status' => 'selesai',
            'periode' => $periode,
            'quarter' => 'Q1',
            'tersimpan' => 'y',
            'verifikasi' => 'n',
        ]);

        $this->actingAs($orangLain)
            ->postJson("/ski/verifikasi/{$penilaian->idpenilaian}/kembalikan", ['catatan_pengembalian' => 'coba'])
            ->assertStatus(403);
    }
}
