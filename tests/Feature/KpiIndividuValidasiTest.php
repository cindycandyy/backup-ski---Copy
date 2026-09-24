<?php

namespace Tests\Feature;

use App\Models\KpiIndividu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Validasi total bobot KPI Individu tidak boleh melebihi 100% per karyawan+periode. */
class KpiIndividuValidasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_submit_kpi_baru_dalam_batas_100_persen_lolos(): void
    {
        $user = User::factory()->create(['akses' => 'user']);

        $this->actingAs($user)->postJson('/kpi-individu', [
            'nama' => 'KPI A', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 60,
            'tipe_validitas' => 'DOKUMEN', 'periode' => now()->year,
        ])->assertOk();
    }

    public function test_submit_kpi_melebihi_100_persen_ditolak(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        KpiIndividu::factory()->create(['karyawan_id' => $user->nik, 'bobot' => 60, 'periode' => now()->year]);

        $this->actingAs($user)->postJson('/kpi-individu', [
            'nama' => 'KPI B', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 50,
            'tipe_validitas' => 'DOKUMEN', 'periode' => now()->year,
        ])->assertStatus(422)->assertJsonValidationErrors('bobot');
    }

    public function test_edit_kpi_sendiri_exclude_dari_perhitungan(): void
    {
        $user = User::factory()->create(['akses' => 'user']);
        $kpi = KpiIndividu::factory()->create(['karyawan_id' => $user->nik, 'bobot' => 60, 'periode' => now()->year]);

        $this->actingAs($user)->postJson('/kpi-individu', [
            'id' => $kpi->id, 'nama' => 'KPI A edit', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 80,
            'tipe_validitas' => 'DOKUMEN', 'periode' => now()->year,
        ])->assertOk();
    }
}
