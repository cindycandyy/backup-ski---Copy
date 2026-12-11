<?php

namespace Tests\Feature;

use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PegawaiPengembanganTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_menandai_dan_mencabut_program_pengembangan(): void
    {
        $dept = Departemen::create(['nama' => 'Departemen SDM']);
        $jab = Jabatan::create(['departemen_id' => $dept->id, 'kode' => 'J1', 'nama' => 'Staf Pemula SDM', 'urutan' => 7]);
        $admin = User::factory()->create(['akses' => 'admin']);

        $payload = [
            'nik' => 'TP90001', 'nama' => 'Peserta Uji', 'departemen_id' => $dept->id,
            'jabatan_id' => $jab->id, 'akses' => 'user', 'password' => 'rahasia123', 'pengembangan' => '1',
        ];

        $this->actingAs($admin)->postJson(route('master-data.pegawai.store'), $payload)->assertOk();
        $u = User::firstWhere('nik', 'TP90001');
        $this->assertTrue($u->pengembangan);
        $this->assertSame('Staf Pemula SDM (Pengembangan)', $u->jabatan);

        // Edit tanpa mencabut: akhiran tidak ganda dan tidak hilang.
        $this->actingAs($admin)->putJson(route('master-data.pegawai.update', $u), array_diff_key($payload, ['password' => 1]))->assertOk();
        $this->assertSame('Staf Pemula SDM (Pengembangan)', $u->fresh()->jabatan);

        // Dicabut admin: akhiran hilang, departemen asal tetap.
        $this->actingAs($admin)->putJson(route('master-data.pegawai.update', $u), array_merge(array_diff_key($payload, ['password' => 1]), ['pengembangan' => '0']))->assertOk();
        $u->refresh();
        $this->assertFalse($u->pengembangan);
        $this->assertSame('Staf Pemula SDM', $u->jabatan);
        $this->assertSame($dept->id, $u->departemen_id);
    }
}
