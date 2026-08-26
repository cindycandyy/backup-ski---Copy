<?php

namespace Tests\Feature;

use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\SoalSoftComp;
use App\Models\StandarSoftComp;
use App\Models\TipeSoftComp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StandarSoftCompTest extends TestCase
{
    use RefreshDatabase;

    private function buatJabatan(int $urutan = 3): Jabatan
    {
        $dept = Departemen::create(['nama' => 'Dept Tes']);

        return Jabatan::create(['departemen_id' => $dept->id, 'kode' => 'JT'.$urutan, 'nama' => 'Jabatan '.$urutan, 'urutan' => $urutan]);
    }

    private function buatSoal(): SoalSoftComp
    {
        $tipe = TipeSoftComp::create(['nama' => 'Kompetensi Inti', 'urutan' => 1]);

        return SoalSoftComp::create(['tipe_soft_comp_id' => $tipe->id, 'kompetensi' => 'Integritas', 'deskripsi' => 'Tes', 'urutan' => 1]);
    }

    public function test_store_bulk_menambah_kombinasi_baru_dan_melewati_yang_sudah_ada(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);
        $jabatanA = $this->buatJabatan(2);
        $jabatanB = $this->buatJabatan(5);
        $soal = $this->buatSoal();

        // 1 kombinasi sudah ada sebelumnya -- harus dilewati, bukan ditimpa/duplikat
        StandarSoftComp::create(['soal_soft_comp_id' => $soal->id, 'jabatan_id' => $jabatanA->id, 'std' => 1]);

        $response = $this->actingAs($admin)->postJson('/soft-comp/standar', [
            'jabatan_id' => [$jabatanA->id, $jabatanB->id],
            'soal_id' => [$soal->id],
        ]);

        $response->assertOk()->assertJson(['ditambah' => 1, 'dilewati' => 1]);

        $this->assertSame(2, StandarSoftComp::count());
        // baris lama (jabatanA) tidak tertimpa std defaultnya
        $this->assertSame(1, StandarSoftComp::where('jabatan_id', $jabatanA->id)->first()->std);
        $this->assertNotNull(StandarSoftComp::where('jabatan_id', $jabatanB->id)->where('soal_soft_comp_id', $soal->id)->first());
    }

    public function test_update_hanya_mengubah_std(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);
        $jabatan = $this->buatJabatan();
        $soal = $this->buatSoal();
        $standar = StandarSoftComp::create(['soal_soft_comp_id' => $soal->id, 'jabatan_id' => $jabatan->id, 'std' => 2]);

        $this->actingAs($admin)->putJson("/soft-comp/standar/{$standar->id}", ['std' => 4])
            ->assertOk();

        $this->assertSame(4, $standar->fresh()->std);
    }

    public function test_destroy_menghapus_baris_standar(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);
        $jabatan = $this->buatJabatan();
        $soal = $this->buatSoal();
        $standar = StandarSoftComp::create(['soal_soft_comp_id' => $soal->id, 'jabatan_id' => $jabatan->id, 'std' => 3]);

        $this->actingAs($admin)->deleteJson("/soft-comp/standar/{$standar->id}")->assertOk();

        $this->assertNull(StandarSoftComp::find($standar->id));
    }

    public function test_non_admin_ditolak(): void
    {
        $user = User::factory()->create(['akses' => 'user']);

        $this->actingAs($user)->getJson('/soft-comp/standar/data')->assertStatus(403);
    }
}
