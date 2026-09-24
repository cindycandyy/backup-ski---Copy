<?php

namespace Database\Factories;

use App\Models\KpiIndividu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiIndividu>
 */
class KpiIndividuFactory extends Factory
{
    protected $model = KpiIndividu::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'karyawan_id' => 'TP1'.fake()->unique()->numerify('####'),
            'no_urut' => 1,
            'nama' => fake()->sentence(4),
            'tipe_kpi' => 'Teknis Individu',
            'target' => '100%',
            'bobot' => 20,
            'polaritas' => 'Maximize',
            'tipe_cascade' => 'Direct',
            'tipe_target_bulanan' => 'Rata-rata',
            'frekuensi' => 'Quarterly',
            'tipe_validitas' => 'DOKUMEN',
            'status' => 'aktif',
            'status_approval' => 'menunggu_atasan',
            'periode' => now()->year,
        ];
    }

    public function menungguAtasan(): static
    {
        return $this->state(['status_approval' => 'menunggu_atasan']);
    }

    public function menungguAtasan2(): static
    {
        return $this->state(['status_approval' => 'menunggu_atasan_2', 'skor_atasan' => 3]);
    }

    public function menungguAdmin(): static
    {
        return $this->state([
            'status_approval' => 'menunggu_admin',
            'skor_atasan' => 3,
            'skor_atasan_2' => 3,
        ]);
    }

    public function aktif(): static
    {
        return $this->state(['status_approval' => 'aktif']);
    }
}
