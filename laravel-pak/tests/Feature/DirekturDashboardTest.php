<?php

namespace Tests\Feature;

use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dashboard Direktur: gating jabatan.urutan=1 + akses dashboard oleh user yang tidak berhak. */
class DirekturDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(int $urutanJabatan, string $akses = 'atasan'): User
    {
        $departemen = Departemen::create(['nama' => 'Direktorat Uji']);
        $jabatan = Jabatan::create([
            'departemen_id' => $departemen->id,
            'kode' => 'JBT'.$urutanJabatan,
            'nama' => 'Jabatan Urutan '.$urutanJabatan,
            'urutan' => $urutanJabatan,
        ]);

        return User::factory()->create([
            'akses' => $akses,
            'jabatan_id' => $jabatan->id,
            'departemen_id' => $departemen->id,
        ]);
    }

    public function test_direktur_bisa_akses_dashboard(): void
    {
        $direktur = $this->buatUser(urutanJabatan: 1);

        $this->actingAs($direktur)->get(route('direktur.dashboard.index'))->assertOk();
    }

    public function test_svp_dengan_akses_atasan_ditolak_404(): void
    {
        $svp = $this->buatUser(urutanJabatan: 2);

        $this->actingAs($svp)->get(route('direktur.dashboard.index'))->assertNotFound();
    }

    public function test_user_biasa_ditolak_403_oleh_middleware_role(): void
    {
        $user = $this->buatUser(urutanJabatan: 1, akses: 'user');

        $this->actingAs($user)->get(route('direktur.dashboard.index'))->assertForbidden();
    }

    public function test_endpoint_data_mengembalikan_rekap_departemen(): void
    {
        $direktur = $this->buatUser(urutanJabatan: 1);

        $this->actingAs($direktur)->getJson(route('direktur.dashboard.data'))
            ->assertOk()
            ->assertJsonStructure(['pesan', 'departemen']);
    }
}
