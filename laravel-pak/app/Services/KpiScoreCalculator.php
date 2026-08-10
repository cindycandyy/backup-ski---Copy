<?php

namespace App\Services;

use App\Models\KpiIndividu;
use App\Models\User;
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

    /**
     * Kuartal mana yang wajib diisi untuk satu KPI, berdasarkan `frekuensi`.
     * 'Yearly' cuma wajib Q4 (mis. survey kepuasan tahunan) -- Q1-Q3 memang di luar
     * cakupan, bukan "belum dinilai". Frekuensi lain (Quarterly/Monthly/Semesteran)
     * tetap wajib 4 kuartal seperti perilaku sebelumnya.
     *
     * @return list<string>
     */
    public function kuartalWajib(?string $frekuensi): array
    {
        return $frekuensi === 'Yearly' ? ['Q4'] : ['Q1', 'Q2', 'Q3', 'Q4'];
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

    /**
     * Rekap total_bobot/total_pencapaian semua karyawan yang punya KPI pada satu periode.
     * Dipakai halaman Laporan KPI Individu admin.
     *
     * @return Collection<int, array{nik: string, nama: string, jabatan: string, departemen: string, total_bobot: float, total_pencapaian: float}>
     */
    public function rekapSemuaKaryawan(int $periode, ?string $departemen = null): Collection
    {
        $nikList = KpiIndividu::where('periode', $periode)->aktif()->distinct()->pluck('karyawan_id');

        return $nikList
            ->map(function (string $nik) use ($periode) {
                $pegawai = User::firstWhere('nik', $nik);
                $hasil = $this->hitungTotalKaryawan($nik, $periode);

                return [
                    'nik' => $nik,
                    'nama' => $pegawai->nama ?? '-',
                    'jabatan' => $pegawai->jabatan ?? '-',
                    'departemen' => $pegawai->departemen ?? '-',
                    'total_bobot' => $hasil['total_bobot'],
                    'total_pencapaian' => $hasil['total_pencapaian'],
                ];
            })
            ->when($departemen, fn (Collection $c) => $c->filter(fn ($r) => $r['departemen'] === $departemen))
            ->sortBy('nama')
            ->values();
    }

    /**
     * Rincian per-KPI (termasuk capaian Q1-Q4 & achievement) untuk 1 karyawan.
     * Dipakai panel detail Laporan KPI Individu admin (progress bar per KPI).
     *
     * @return array{pegawai: array{nik: string, nama: string, jabatan: string, departemen: string}, items: Collection}
     */
    public function rekapDetailKaryawan(string $nik, int $periode): array
    {
        $pegawai = User::firstWhere('nik', $nik);
        $hasil = $this->hitungTotalKaryawan($nik, $periode);

        return [
            'pegawai' => [
                'nik' => $nik,
                'nama' => $pegawai->nama ?? '-',
                'jabatan' => $pegawai->jabatan ?? '-',
                'departemen' => $pegawai->departemen ?? '-',
            ],
            'items' => $hasil['items']->map(function (array $r) {
                $kuartalWajib = $this->kuartalWajib($r['kpi']->frekuensi);
                $jmlTerisi = collect($kuartalWajib)->filter(fn ($q) => $r['capaian'][$q] !== null)->count();

                return [
                    'id' => $r['kpi']->id,
                    'nama' => $r['kpi']->nama,
                    'sub' => $r['kpi']->sub,
                    'target' => $r['kpi']->target,
                    'bobot' => (float) $r['kpi']->bobot,
                    'polaritas' => $r['kpi']->polaritas,
                    'tipe_kpi' => $r['kpi']->tipe_kpi,
                    'frekuensi' => $r['kpi']->frekuensi,
                    'capaian' => $r['capaian'],
                    'achievement' => $r['achievement'],
                    'kuartal_wajib' => $kuartalWajib,
                    'jml_kuartal_terisi' => $jmlTerisi,
                ];
            })->values(),
        ];
    }
}
