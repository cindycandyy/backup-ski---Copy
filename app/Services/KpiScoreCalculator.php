<?php

namespace App\Services;

use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\KpiPunishmentReward;
use App\Models\User;
use App\Support\PegawaiLookup;
use Illuminate\Support\Collection;

/**
 * Port dari fungsiKpiIndividu.php (aplikasi PHP native lama).
 * Satu sumber kebenaran untuk formula achievement/kontribusi/total KPI Individu.
 */
class KpiScoreCalculator
{
    public function __construct(private readonly PenilaianCapaianResolver $resolver) {}

    /**
     * @return array<string, mixed>
     */
    private function formatPenilaianCapaian(KpiCapaianKuartal $c, string $karyawanNik, int $periode): array
    {
        $label = $this->resolver->labelUntukKaryawan(
            $c->status_penilaian,
            $karyawanNik,
            $periode,
            $c->dinilai_oleh,
            $c->dikembalikan_oleh,
            $c->skor_final,
        );

        return [
            'status_penilaian' => $c->status_penilaian,
            'skor_final' => $c->skor_final,
            'status_penilaian_label' => $label['label'],
            'nama_reviewer_aktif' => $label['nama_reviewer_aktif'],
        ];
    }

    /**
     * @param  array<string, float|null>  $capaian  ['Q1'=>.., 'Q2'=>.., 'Q3'=>.., 'Q4'=>..]
     * @param  list<string>  $kuartalWajib  kuartal yang wajib diisi utk frekuensi KPI ini (lihat kuartalWajib())
     *
     * Kuartal WAJIB yang belum diisi dihitung sbg 0, BUKAN dikecualikan dari rata-rata --
     * tanpa ini, karyawan bisa curang dgn cara TIDAK submit evidence utk kuartal yang
     * hasilnya jelek (nilainya dianggap "belum ada data" alih-alih 0), sehingga rata-rata
     * cuma dihitung dari kuartal-kuartal bagus yang dipilih sendiri. Kuartal DI LUAR
     * cakupan (mis. Q1-Q3 pada KPI Yearly yang cuma wajib Q4) tetap dikecualikan sepenuhnya,
     * bukan 0, krn memang tidak relevan dinilai -- bukan "belum diisi".
     */
    public function hitungAchievement(array $capaian, array $kuartalWajib = ['Q1', 'Q2', 'Q3', 'Q4']): ?float
    {
        $relevan = array_intersect_key($capaian, array_flip($kuartalWajib));
        if (count($relevan) === 0) {
            return null;
        }

        $dinilai = array_map(fn ($v) => $v ?? 0.0, $relevan);

        return array_sum($dinilai) / count($dinilai);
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
     * KPI frekuensi=Monthly disimpan sbg beberapa baris (1/bulan) di dalam 1 kuartal --
     * kuartal dianggap terisi kalau minimal 1 bulan di dalamnya sudah ada capaian,
     * nilainya = rata-rata bulan yang terisi (bulan yg belum diisi diabaikan, bukan dianggap 0).
     *
     * @return array<string, float|null>
     */
    public function ambilCapaian(KpiIndividu $kpi, int $periode): array
    {
        $capaian = ['Q1' => null, 'Q2' => null, 'Q3' => null, 'Q4' => null];
        $baris = $kpi->capaianKuartal->where('tahun', $periode);

        if ($kpi->frekuensi === 'Monthly') {
            foreach (array_keys($capaian) as $kuartal) {
                $nilaiBulan = $baris->where('kuartal', $kuartal)->whereNotNull('bulan')
                    ->pluck('persentase_capaian')->filter(fn ($v) => $v !== null)
                    ->map(fn ($v) => (float) $v);

                $capaian[$kuartal] = $nilaiBulan->count() > 0 ? $nilaiBulan->avg() : null;
            }

            return $capaian;
        }

        $baris->each(function ($c) use (&$capaian) {
            $capaian[$c->kuartal] = $c->persentase_capaian !== null ? (float) $c->persentase_capaian : null;
        });

        return $capaian;
    }

    /** 3 bulan per kuartal (Q1=Jan-Mar, ..., Q4=Okt-Des) -- dipakai form Upload Capaian KPI Monthly. */
    public function bulanDalamKuartal(string $kuartal): array
    {
        $awal = ['Q1' => 1, 'Q2' => 4, 'Q3' => 7, 'Q4' => 10][$kuartal] ?? 1;

        return [$awal, $awal + 1, $awal + 2];
    }

    /**
     * Hitung achievement/kontribusi 1 KPI (dipakai setelah upload capaian, tidak perlu query semua KPI).
     *
     * @return array{kpi: KpiIndividu, capaian: array, achievement: float|null, kontribusi: float}
     */
    public function hitungSatuKpi(KpiIndividu $kpi, int $periode): array
    {
        $capaian = $this->ambilCapaian($kpi, $periode);
        $achievement = $this->hitungAchievement($capaian, $this->kuartalWajib($kpi->frekuensi));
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

        $pr = $this->punishmentRewardAktif($nik, $periode);
        if ($pr !== null) {
            $arah = $pr->tipe === 'punishment' ? -1 : 1;
            // Poin persen (bukan perkalian) terhadap skala total_bobot, spy "punishment 10"
            // konsisten berarti "pencapaian akhir turun 10 poin persen" pada kasus umum
            // total_bobot = 100. Diclamp ke [0, total_bobot] spy reward tidak bisa melebihi
            // bobot maksimum & punishment tidak bisa bikin nilai negatif.
            $totalPencapaian = max(0.0, min($totalBobot, $totalPencapaian + $arah * ($pr->persen / 100) * $totalBobot));
        }

        return [
            'total_bobot' => $totalBobot,
            'total_pencapaian' => $totalPencapaian,
            'items' => $items,
            'punishment_reward' => $pr,
        ];
    }

    /** Record punishment/reward aktif utk 1 karyawan/periode -- prioritas: khusus karyawan > berlaku semua. */
    public function punishmentRewardAktif(string $nik, int $periode): ?KpiPunishmentReward
    {
        return KpiPunishmentReward::untukKaryawanPeriode($nik, $periode)
            ->orderByRaw('karyawan_id IS NULL') // baris khusus (karyawan_id terisi) diutamakan
            ->first();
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
        $pegawaiByNik = PegawaiLookup::byNik($nikList);

        return $nikList
            ->map(function (string $nik) use ($periode, $pegawaiByNik) {
                $pegawai = $pegawaiByNik->get($nik);
                $hasil = $this->hitungTotalKaryawan($nik, $periode);

                return [
                    'nik' => $nik,
                    'nama' => $pegawai->nama ?? '-',
                    'jabatan' => $pegawai->jabatan ?? '-',
                    'departemen' => $pegawai->departemen ?? '-',
                    'total_bobot' => $hasil['total_bobot'],
                    'total_pencapaian' => $hasil['total_pencapaian'],
                    'punishment_reward' => $hasil['punishment_reward'],
                ];
            })
            ->when($departemen, fn (Collection $c) => $c->filter(fn ($r) => $r['departemen'] === $departemen))
            ->sortBy('nama')
            ->values();
    }

    /**
     * Status pengisian KPI semua karyawan aktif pada satu periode -- siapa yang sudah dan
     * belum input KPI, dikelompokkan per departemen. Beda dgn rekapSemuaKaryawan() yang
     * hanya mendaftar karyawan yang SUDAH punya KPI, ini mulai dari seluruh karyawan aktif.
     *
     * @return Collection<int, array{departemen: string, sudah_isi: int, belum_isi: int, karyawan: Collection}>
     */
    public function statusPengisianKpi(int $periode): Collection
    {
        $nikSudahIsi = KpiIndividu::where('periode', $periode)->aktif()->distinct()->pluck('karyawan_id')->all();

        return User::where('aktif', true)
            ->orderBy('departemen')
            ->orderBy('nama')
            ->get(['nik', 'nama', 'jabatan', 'departemen'])
            ->map(fn (User $u) => [
                'nik' => $u->nik,
                'nama' => $u->nama,
                'jabatan' => $u->jabatan ?? '-',
                'departemen' => $u->departemen ?? '-',
                'sudah_isi' => in_array($u->nik, $nikSudahIsi, true),
            ])
            ->groupBy('departemen')
            ->map(fn (Collection $karyawan, string $departemen) => [
                'departemen' => $departemen,
                'sudah_isi' => $karyawan->where('sudah_isi', true)->count(),
                'belum_isi' => $karyawan->where('sudah_isi', false)->count(),
                'karyawan' => $karyawan->sortBy('nama')->values(),
            ])
            ->sortBy('departemen')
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
            'total_bobot' => $hasil['total_bobot'],
            'total_pencapaian' => $hasil['total_pencapaian'],
            'items' => $hasil['items']->map(function (array $r) use ($nik, $periode) {
                $kuartalWajib = $this->kuartalWajib($r['kpi']->frekuensi);
                $jmlTerisi = collect($kuartalWajib)->filter(fn ($q) => $r['capaian'][$q] !== null)->count();

                $penilaian = $r['kpi']->capaianKuartal
                    ->where('tahun', $periode)
                    ->mapWithKeys(fn (KpiCapaianKuartal $c) => [
                        ($c->bulan !== null ? "{$c->kuartal}-{$c->bulan}" : $c->kuartal) => $this->formatPenilaianCapaian($c, $nik, $periode),
                    ]);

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
                    'kontribusi' => $r['kontribusi'],
                    'kuartal_wajib' => $kuartalWajib,
                    'jml_kuartal_terisi' => $jmlTerisi,
                    'penilaian' => $penilaian,
                ];
            })->values(),
        ];
    }
}
