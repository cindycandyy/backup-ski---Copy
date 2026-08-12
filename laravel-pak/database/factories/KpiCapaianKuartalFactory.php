<?php

namespace Database\Factories;

use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiCapaianKuartal>
 */
class KpiCapaianKuartalFactory extends Factory
{
    protected $model = KpiCapaianKuartal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kpi_individu_id' => KpiIndividu::factory(),
            'kuartal' => 'Q1',
            'tahun' => now()->year,
            'persentase_capaian' => 75,
            'klaim_skor' => 3,
            'status_penilaian' => 'menunggu_atasan_1',
        ];
    }

    public function menungguAtasan1(): static
    {
        return $this->state(['status_penilaian' => 'menunggu_atasan_1']);
    }

    public function menungguAtasan2(): static
    {
        return $this->state(['status_penilaian' => 'menunggu_atasan_2', 'skor_final' => 3]);
    }

    public function menungguAdmin(): static
    {
        return $this->state(['status_penilaian' => 'menunggu_admin', 'skor_final' => 3]);
    }

    public function disetujui(): static
    {
        return $this->state(['status_penilaian' => 'disetujui', 'skor_final' => 3]);
    }
}
