<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiPilihanFormTest extends TestCase
{
    use RefreshDatabase;

    private function ajukan(string $frekuensi, string $validitas)
    {
        return $this->actingAs(User::factory()->create())->postJson('/kpi-individu', [
            'nama' => 'KPI A', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 10,
            'frekuensi' => $frekuensi, 'tipe_validitas' => $validitas, 'periode' => now()->year,
        ]);
    }

    public function test_kolom_formulir_excel_tersimpan(): void
    {
        $isian = [
            'satuan' => '%', 'polaritas' => 'Minimize', 'data_konsolidasi' => 'Nilai Akhir',
            'data_producer' => 'Dep. Audit', 'target' => '95%', 'kriteria_penilaian' => 'Selesai jika disetujui',
        ];

        $this->actingAs(User::factory()->create())->postJson('/kpi-individu', $isian + [
            'nama' => 'KPI B', 'tipe_kpi' => 'Teknis Individu', 'bobot' => 10,
            'frekuensi' => 'Yearly', 'tipe_validitas' => 'DOKUMEN', 'periode' => now()->year,
        ])->assertOk();

        $this->assertDatabaseHas('kpi_individu', ['nama' => 'KPI B'] + $isian);
    }

    public function test_monthly_dan_sistem_ditolak(): void
    {
        $this->ajukan('Monthly', 'SISTEM')->assertJsonValidationErrors(['frekuensi', 'tipe_validitas']);
    }

    public function test_validitas_keduanya_tersimpan(): void
    {
        $this->ajukan('Quarterly', 'KEDUANYA')->assertOk();
        $this->assertDatabaseHas('kpi_individu', ['nama' => 'KPI A', 'tipe_validitas' => 'KEDUANYA']);
    }
}
