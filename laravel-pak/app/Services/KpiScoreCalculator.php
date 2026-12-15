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
            'persentase_capaian' => $c->persentase_capaian !== null ? (float) $c->persentase_capaian : null,
            'target_angka' => $c->target_angka !== null ? (float) $c->target_angka : null,
            'realisasi' => $c->realisasi !== null ? (float) $c->realisasi : null,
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
     * Periode <= config('app.tahun_hanya_q4') (masa migrasi) semua KPI cuma wajib Q4.
     *
     * @return list<string>
     */
    public function kuartalWajib(?string $frekuensi, int $periode): array
    {
        return $frekuensi === 'Yearly' || $periode <= config('app.tahun_hanya_q4') ? ['Q4'] : ['Q1', 'Q2', 'Q3', 'Q4'];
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
     * @return array{kpi: KpiIndividu, capaian: array, achievement: float|null, kontribusi: float, gabungan: array{target: float, realisasi: float}|null}
     */
    public function hitungSatuKpi(KpiIndividu $kpi, int $periode): array
    {
        $capaian = $this->ambilCapaian($kpi, $periode);
        $wajib = $this->kuartalWajib($kpi->frekuensi, $periode);
        $barisRealisasi = ($kpi->frekuensi !== 'Monthly' && ! $kpi->adalahRata())
            ? $kpi->capaianKuartal->where('tahun', $periode)->filter(fn (KpiCapaianKuartal $c) => $c->realisasi !== null)
            : collect();

        $gabungan = null;
        if ($barisRealisasi->isNotEmpty()) {
            $totalTarget = round((float) $barisRealisasi->sum(fn (KpiCapaianKuartal $c) => (float) ($c->target_angka ?? 0)), 2);
            $totalRealisasi = round((float) $barisRealisasi->sum(fn (KpiCapaianKuartal $c) => (float) $c->realisasi), 2);
            $gabungan = [
                'target' => $totalTarget,
                'realisasi' => $totalRealisasi,
            ];
            $achievement = KpiIndividu::hitungPersentaseRealisasi($totalTarget, $totalRealisasi, $kpi->polaritasHitung(), $kpi->target);
        } else {
            $achievement = $this->hitungAchievement($capaian, $wajib);
        }

        $kontribusi = $this->hitungKontribusi($achievement, (float) $kpi->bobot);

        return [
            'kpi' => $kpi,
            'capaian' => $capaian,
            'achievement' => $achievement,
            'kontribusi' => $kontribusi,
            'gabungan' => $gabungan,
        ];
    }

    /**
     * Hitung total pencapaian & total bobot semua KPI milik satu karyawan/periode.
     *
     * @return array{total_bobot: float, total_pencapaian: float, items: Collection}
     */
    public function hitungTotalKaryawan(string $nik, int $periode): array
    {
        $kpiList = KpiIndividu::with([
            'capaianKuartal' => fn ($q) => $q->where('tahun', $periode), // draft (belum dikirim) tidak boleh masuk skor
        ])
            ->untukKaryawanPeriode($nik, $periode)
            ->aktif()
            ->urutNoUrut()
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
                $kpiList = KpiIndividu::tanpaBarisJudul(
                    $hasil['items']->pluck('kpi')->reject(fn (KpiIndividu $k) => $k->sub === 'KPI Wajib')
                );
                $belum = $kpiList->reject(fn (KpiIndividu $k) => $k->capaianKuartal
                    ->where('tahun', $periode)->contains('status_penilaian', 'disetujui'));
                $kpiTotal = KpiIndividu::jumlahKpiUtama($kpiList);

                return [
                    'nik' => $nik,
                    'nama' => $pegawai->nama ?? '-',
                    'jabatan' => $pegawai->jabatan ?? '-',
                    'departemen' => $pegawai->departemen ?? '-',
                    'total_bobot' => $hasil['total_bobot'],
                    'total_pencapaian' => $hasil['total_pencapaian'],
                    'punishment_reward' => $hasil['punishment_reward'],
                    // Dihitung per KPI utama (tanpa KPI Wajib & baris judul); dinilai jika tiap sub punya capaian disetujui.
                    'kpi_total' => $kpiTotal,
                    'kpi_dinilai' => $kpiTotal - KpiIndividu::jumlahKpiUtama($belum),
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
            'total_bobot' => $hasil['total_bobot'],
            'total_pencapaian' => $hasil['total_pencapaian'],
            'items' => $hasil['items']->map(function (array $r) use ($nik, $periode) {
                $kuartalWajib = $this->kuartalWajib($r['kpi']->frekuensi, $periode);
                $jmlTerisi = collect($kuartalWajib)->filter(fn ($q) => $r['capaian'][$q] !== null)->count();

                $penilaian = $r['kpi']->capaianKuartal
                    ->where('tahun', $periode)
                    ->mapWithKeys(fn (KpiCapaianKuartal $c) => [
                        ($c->bulan !== null ? "{$c->kuartal}-{$c->bulan}" : $c->kuartal) => $this->formatPenilaianCapaian($c, $nik, $periode),
                    ]);

                return [
                    ...$r['kpi']->only([
                        'definisi', 'tujuan_kpi', 'tipe_validitas', 'formula_penilaian', 'kriteria_penilaian',
                        'satuan', 'data_konsolidasi', 'data_producer',
                        'kriteria_skor_4', 'kriteria_skor_3', 'kriteria_skor_2', 'kriteria_skor_1',
                    ]),
                    'id' => $r['kpi']->id,
                    'nama' => $r['kpi']->nama,
                    'induk' => $r['kpi']->induk,
                    'sub' => $r['kpi']->sub,
                    'target' => $r['kpi']->target,
                    'satuan' => $r['kpi']->satuan_realisasi ?: $r['kpi']->satuan,
                    'bobot' => (float) $r['kpi']->bobot,
                    'polaritas' => $r['kpi']->polaritasHitung(),
                    'tipe_kpi' => $r['kpi']->tipe_kpi,
                    'frekuensi' => $r['kpi']->frekuensi,
                    'capaian' => $r['capaian'],
                    'achievement' => $r['achievement'],
                    'kontribusi' => $r['kontribusi'],
                    'gabungan' => $r['gabungan'],
                    'akumulasi' => $r['kpi']->dataAkumulasi($periode),
                    'kuartal_wajib' => $kuartalWajib,
                    'jml_kuartal_terisi' => $jmlTerisi,
                    'penilaian' => $penilaian,
                ];
            })->values(),
        ];
    }
}
