<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PegawaiFotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_hapus_foto_pegawai(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['akses' => 'admin']);
        $pegawai = User::factory()->create(['akses' => 'user', 'foto' => 'contoh.jpg']);
        Storage::disk('public')->put('fotoProfil/contoh.jpg', 'isi-dummy');

        $this->actingAs($admin)->deleteJson('/master-data/pegawai/'.$pegawai->id.'/foto')
            ->assertOk()
            ->assertJson(['pesan' => 'berhasil']);

        $this->assertNull($pegawai->fresh()->foto);
        Storage::disk('public')->assertMissing('fotoProfil/contoh.jpg');
    }

    public function test_hapus_foto_pegawai_yang_tidak_punya_foto_ditolak(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);
        $pegawai = User::factory()->create(['akses' => 'user', 'foto' => null]);

        $this->actingAs($admin)->deleteJson('/master-data/pegawai/'.$pegawai->id.'/foto')
            ->assertStatus(422);
    }

    public function test_bukan_admin_tidak_bisa_hapus_foto_pegawai(): void
    {
        $bukanAdmin = User::factory()->create(['akses' => 'user']);
        $pegawai = User::factory()->create(['akses' => 'user', 'foto' => 'contoh.jpg']);

        $this->actingAs($bukanAdmin)->deleteJson('/master-data/pegawai/'.$pegawai->id.'/foto')
            ->assertStatus(403);
    }
}
