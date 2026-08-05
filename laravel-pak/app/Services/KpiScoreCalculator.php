<?php

namespace App\Services;

use App\Models\KpiIndividu;
use Illuminate\Support\Collection;

/**
 * Port dari fungsiKpiIndividu.php (aplikasi PHP native lama).
 * Satu sumber kebenaran untuk formula achievement/kontribusi/total KPI Individu.
 */
class KpiScoreCalculator
{
    /**
     * @param  array<string, float|null>  $capaian  ['Q1'=>.., 'Q2'=>.., 'Q3'=>.., 'Q4'=>..]
     */
    public function hitungAchievement(array $capaian): ?float
    {
        $terisi = array_filter($capaian, fn ($v) => $v !== null);
        if (count($terisi) === 0) {
            return null;
        }

        return array_sum($terisi) / count($terisi);
    }

    public function hitungKontribusi(?float $achievement, float $bobot): float
    {
        $ach = $achievement ?? 0;

        return ($ach / 100) * $bobot;
    }

    /** Warna segmen progress bar (server-side). SINKRONKAN dengan warnaSegmenJs() di resources/js jika threshold berubah. */
    public function warnaSegmen(?float $persen): string
    {
        if ($persen === null) {
            return '#e0e0e0'; // abu-abu: belum diisi
        }
        if ($persen < 40) {
            return '#dc3545'; // merah
        }
        if ($persen < 80) {
            return '#ffc107'; // kuning
        }

        return '#28a745'; // hijau
    }

    /**
     * @return array<string, float|null>
     */
    public function ambilCapaian(KpiIndividu $kpi, int $periode): array
    {
        $capaian = ['Q1' => null, 'Q2' => null, 'Q3' => null, 'Q4' => null];

        $kpi->capaianKuartal
            ->where('tahun', $periode)
            ->each(function ($c) use (&$capaian) {
                $capaian[$c->kuartal] = $c->persentase_capaian !== null ? (float) $c->persentase_capaian : null;
            });

        return $capaian;
    }

    /**
     * Hitung achievement/kontribusi 1 KPI (dipakai setelah upload capaian, tidak perlu query semua KPI).
     *
     * @return array{kpi: KpiIndividu, capaian: array, achievement: float|null, kontribusi: float}
     */
    public function hitungSatuKpi(KpiIndividu $kpi, int $periode): array
    {
        $capaian = $this->ambilCapaian($kpi, $periode);
        $achievement = $this->hitungAchievement($capaian);
        $kontribusi = $this->hitungKontribusi($achievement, (float) $kpi->bobot);

        return compact('kpi', 'capaian', 'achievement', 'kontribusi');
    }

    /**
     * Hitung total pencapaian & total bobot semua KPI milik satu karyawan/periode.
     *
     * @return array{total_bobot: float, total_pencapaian: float, items: Collection}
     */
    public function hitungTotalKaryawan(string $nik, int $periode): array
    {
        $kpiList = KpiIndividu::with('capaianKuartal')
            ->untukKaryawanPeriode($nik, $periode)
            ->aktif()
            ->orderBy('no_urut')
            ->orderBy('id')
            ->get();

        $totalBobot = 0.0;
        $totalPencapaian = 0.0;

        $items = $kpiList->map(function (KpiIndividu $kpi) use ($periode, &$totalBobot, &$totalPencapaian) {
            $hasil = $this->hitungSatuKpi($kpi, $periode);
            $totalBobot += (float) $kpi->bobot;
            $totalPencapaian += $hasil['kontribusi'];

            return $hasil;
        });

        // dibatasi maksimum = total_bobot, sesuai spek
        $totalPencapaian = min($totalPencapaian, $totalBobot);

        return [
            'total_bobot' => $totalBobot,
            'total_pencapaian' => $totalPencapaian,
            'items' => $items,
        ];
    }
}
