<?php

namespace App\Services;

use App\Models\KpiIndividu;
use App\Models\PenyesuaianPak;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Nilai PAK (Penilaian Akhir Karyawan) gabungan -- port formula hasilPAK.php:
 *     Nilai PAK = (Soft Comp x 0.2) + (KPI Individu x 0.7) + (Hard Comp x 0.1)
 * Skala akhir 0-4 (seperti IPK), dikonfirmasi user 26 Agustus 2026 -- bobot sama persis
 * dgn kode lama, cuma slot "SKI x 0.7" digantikan KPI Individu (modul SKI sudah dihapus).
 *
 * KPI Individu diukur sbg persentase pencapaian (0-100%), BUKAN skor 1-4 langsung dari
 * penilai manusia spt Soft/Hard Comp -- diskalakan ke 0-4 dgn cara yang sama persis dgn
 * Hard Comp (bagi skor maksimal, kali 4), bukan dikonversi lewat breakpoint kategori.
 *
 * Soft Comp nilai_kkj skalanya 0-5 (sejak migrasi opsi jawaban 4->6 pilihan, lihat
 * SoftKkjScoreCalculator::MAKS_SKALA) -- HARUS dinormalisasi ke 0-4 dulu sebelum dikali
 * bobot 0.2, supaya kontribusi maksimalnya konsisten dgn Hard Comp (maks 0.8, bukan 1.0)
 * dan Nilai PAK akhir benar-benar terbatas 0-4. Field `pak_20` yang sudah ada di
 * SoftKkjScoreCalculator BELUM dinormalisasi (nilai_kkj x 0.2 langsung dari skala 0-5),
 * sengaja TIDAK dipakai di sini -- dihitung ulang dari nilai_kkj mentah.
 */
class NilaiPakCalculator
{
    /** Skala nilai_kkj Soft Comp saat ini (lihat SoftKkjScoreCalculator::MAKS_SKALA). */
    private const SKALA_SOFT_COMP = 5;

    private const SKALA_AKHIR = 4;

    public const BOBOT_KPI = 0.7;

    public const BOBOT_SOFT_COMP = 0.2;

    public const BOBOT_HARD_COMP = 0.1;

    public const BATAS_PENYESUAIAN = 0.30;

    public function __construct(
        private readonly KpiScoreCalculator $kpiCalculator,
        private readonly SoftKkjScoreCalculator $softCalculator,
        private readonly HasilHardCompQuery $hardQuery,
    ) {}

    /**
     * @return array{
     *   kpi_persen: float|null, kpi_skala4: float, kpi_kontribusi: float,
     *   soft_nilai_kkj: float|null, soft_skala4: float, soft_kontribusi: float,
     *   hard_nilai_kkj: float|null, hard_kontribusi: float,
     *   nilai_pak: float|null, kategori: array{huruf: string, label: string, warna: string},
     *   penyesuaian: float, alasan_penyesuaian: string|null,
     *   nilai_akhir: float|null, kategori_akhir: array{huruf: string, label: string, warna: string}
     * }
     */
    public function hitungSatuKaryawan(string $nik, int $periode, PenyesuaianPak|false|null $penyesuaianRow = false): array
    {
        $kpi = $this->kpiCalculator->hitungTotalKaryawan($nik, $periode);
        $kpiPersen = $kpi['total_bobot'] > 0 ? ($kpi['total_pencapaian'] / $kpi['total_bobot']) * 100 : null;

        // total_bobot=0 punya 2 penyebab beda yg HARUS dibedakan: (a) karyawan memang belum
        // punya KPI sama sekali (wajar 0, spy admin tahu datanya belum lengkap -- lihat
        // rekapSemuaKaryawan()), vs (b) karyawan SUDAH submit KPI tapi approval-nya belum
        // selesai/mandek (status_approval blm 'aktif') -- kasus (b) TIDAK boleh dinilai 0,
        // krn itu menghukum keterlambatan approval (yg bukan salah karyawan / bisa disalah-
        // gunakan menahan approval utk menjatuhkan nilai orang) sbg seolah gagal total.
        $punyaKpiBelumAktif = $kpiPersen === null
            && KpiIndividu::where('karyawan_id', $nik)->where('periode', $periode)->exists();

        $kpiSkala4 = match (true) {
            $kpiPersen !== null => min(self::SKALA_AKHIR, ($kpiPersen / 100) * self::SKALA_AKHIR),
            $punyaKpiBelumAktif => null,
            default => 0.0,
        };
        $kpiKontribusi = $kpiSkala4 !== null ? round($kpiSkala4 * self::BOBOT_KPI, 2) : null;

        $soft = $this->softCalculator->nilaiAkhir($nik, $periode);
        $softNilaiKkj = $soft['nilai_kkj'] ?? null;
        $softSkala4 = $softNilaiKkj !== null ? min(self::SKALA_AKHIR, ($softNilaiKkj / self::SKALA_SOFT_COMP) * self::SKALA_AKHIR) : 0.0;
        $softKontribusi = round($softSkala4 * self::BOBOT_SOFT_COMP, 2);

        $hard = $this->hardQuery->detailPerTipe($nik, $periode);
        $hardNilaiKkj = $hard['items']->isNotEmpty() ? $hard['nilai_kkj'] : null;
        $hardKontribusi = round(($hardNilaiKkj ?? 0.0) * self::BOBOT_HARD_COMP, 2);

        // KPI belum bisa dinilai (masih diproses approval) -> Nilai PAK ikut belum final,
        // BUKAN dihitung seolah kontribusi KPI-nya 0 (lihat komentar $punyaKpiBelumAktif di atas).
        $nilaiPak = $kpiKontribusi !== null ? round($kpiKontribusi + $softKontribusi + $hardKontribusi, 2) : null;

        $record = $penyesuaianRow === false
            ? PenyesuaianPak::where('nik', $nik)->where('periode', $periode)->first()
            : $penyesuaianRow;

        $penyesuaian = $record !== null ? round((float) $record->nilai, 2) : 0.0;
        $alasanPenyesuaian = $record?->alasan;
        $nilaiAkhir = $nilaiPak !== null
            ? round(max(0.0, min(self::SKALA_AKHIR, $nilaiPak + $penyesuaian)), 2)
            : null;

        return [
            'kpi_persen' => $kpiPersen !== null ? round($kpiPersen, 2) : null,
            'kpi_skala4' => $kpiSkala4 !== null ? round($kpiSkala4, 2) : null,
            'kpi_kontribusi' => $kpiKontribusi,
            'soft_nilai_kkj' => $softNilaiKkj,
            'soft_skala4' => round($softSkala4, 2),
            'soft_kontribusi' => $softKontribusi,
            'hard_nilai_kkj' => $hardNilaiKkj,
            'hard_kontribusi' => $hardKontribusi,
            'kpi_belum_final' => $punyaKpiBelumAktif,
            'nilai_pak' => $nilaiPak,
            'kategori' => $this->kategori($nilaiPak),
            'penyesuaian' => $penyesuaian,
            'alasan_penyesuaian' => $alasanPenyesuaian,
            'nilai_akhir' => $nilaiAkhir,
            'kategori_akhir' => $this->kategori($nilaiAkhir),
        ];
    }

    /**
     * Rekap Nilai PAK semua karyawan aktif (non-admin) utk 1 periode -- dipakai Laporan
     * Penilaian Gabungan admin. Karyawan yang benar-benar belum punya data di ketiga
     * komponen tetap ditampilkan (nilai_pak = 0), supaya admin tahu siapa yang belum lengkap
     * datanya -- BEDA dari HasilHardCompQuery/SoftKkjScoreCalculator yang sengaja sembunyikan
     * baris tanpa hasil (di sana kontribusi ke Nilai PAK, di sini laporan ringkasan akhir).
     * Karyawan yang SUDAH submit KPI tapi approval-nya belum selesai punya nilai_pak=null
     * (lihat kpi_belum_final di hitungSatuKaryawan()), BUKAN 0 -- supaya tidak terlihat
     * seolah gagal total padahal cuma menunggu approval.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rekapSemuaKaryawan(int $periode, ?string $departemen = null, ?callable $filter = null): Collection
    {
        $karyawanList = User::where('aktif', true)->where('akses', '!=', 'admin')
            ->when($departemen, fn ($q, $dep) => $q->where('departemen', $dep))
            ->orderBy('nama')
            ->get(['nik', 'nama', 'jabatan', 'departemen']);

        if ($filter !== null) {
            $karyawanList = $karyawanList->filter($filter)->values();
        }

        $penyesuaianByNik = PenyesuaianPak::where('periode', $periode)
            ->get()
            ->keyBy('nik');

        return $karyawanList
            ->map(function (User $u) use ($periode, $penyesuaianByNik) {
                $hasil = $this->hitungSatuKaryawan($u->nik, $periode, $penyesuaianByNik->get($u->nik));

                return [
                    'nik' => $u->nik,
                    'nama' => $u->nama,
                    'jabatan' => $u->jabatan,
                    'departemen' => $u->departemen,
                    ...$hasil,
                ];
            })
            ->values();
    }

    /**
     * Kategori huruf dari Nilai PAK final -- port hasilPAK.php (bukan bug switch-string
     * sistem lama, lihat HasilHardCompQuery::kategori() utk penjelasan bug itu).
     *
     * @return array{huruf: string, label: string, warna: string}
     */
    public function kategori(?float $nilaiPak): array
    {
        return match (true) {
            $nilaiPak === null => ['huruf' => '-', 'label' => 'Belum Final', 'warna' => 'secondary'],
            $nilaiPak > 3.6 => ['huruf' => 'A', 'label' => 'Sangat Baik', 'warna' => 'success'],
            $nilaiPak > 3.2 => ['huruf' => 'B', 'label' => 'Baik', 'warna' => 'primary'],
            $nilaiPak > 2.8 => ['huruf' => 'C', 'label' => 'Sedang', 'warna' => 'warning'],
            default => ['huruf' => 'D', 'label' => 'Kurang', 'warna' => 'danger'],
        };
    }

    /** Cek apakah nama jabatan termasuk SVP / Pj. SVP / Pjs. SVP. */
    public static function jabatanAdalahSvp(?string $jabatan): bool
    {
        return (bool) preg_match('/^(?:Pjs?\.\s*)?SVP\b/i', (string) ($jabatan ?? ''));
    }

    /**
     * Sebaran kategori A-D seluruh perusahaan dan per departemen untuk 1 periode
     * (semua karyawan aktif non-admin). Memakai kategori yang sudah dihitung dari
     * nilai asli (sebelum) dan nilai akhir (sesudah penyesuaian).
     *
     * @return array{
     *   perusahaan: array{asli: array<string, int>, akhir: array<string, int>, total: int, belum_final: int, belum_data: int},
     *   departemen: array<string, array{asli: array<string, int>, akhir: array<string, int>, total: int, belum_final: int, belum_data: int}>
     * }
     */
    public function sebaranKategori(int $periode): array
    {
        return self::hitungSebaran($this->rekapSemuaKaryawan($periode));
    }

    /**
     * Agregasi sebaran kategori A-D (sebelum vs sesudah penyesuaian) untuk cakupan
     * seluruh perusahaan dan per departemen dari hasil rekap karyawan.
     *
     * @param  Collection<int, array<string, mixed>>  $rekap
     * @return array{
     *   perusahaan: array{asli: array<string, int>, akhir: array<string, int>, total: int, belum_final: int, belum_data: int},
     *   departemen: array<string, array{asli: array<string, int>, akhir: array<string, int>, total: int, belum_final: int, belum_data: int}>
     * }
     */
    public static function hitungSebaran(Collection $rekap): array
    {
        $kosong = static fn (): array => [
            'asli' => ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0],
            'akhir' => ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0],
            'total' => 0,
            'belum_final' => 0,
            'belum_data' => 0,
        ];

        $perusahaan = $kosong();
        $perDepartemen = [];

        $tambah = static function (array &$bucket, array $r): void {
            $nilaiAkhir = array_key_exists('nilai_akhir', $r) ? $r['nilai_akhir'] : $r['nilai_pak'];
            if ($r['nilai_pak'] === null || $nilaiAkhir === null) {
                $bucket['belum_final']++;

                return;
            }

            $punyaData = $r['kpi_persen'] !== null || $r['soft_nilai_kkj'] !== null || $r['hard_nilai_kkj'] !== null;
            if (! $punyaData) {
                $bucket['belum_data']++;

                return;
            }

            $hurufAsli = $r['kategori']['huruf'] ?? '-';
            $hurufAkhir = ($r['kategori_akhir'] ?? $r['kategori'])['huruf'] ?? $hurufAsli;
            if (! isset($bucket['asli'][$hurufAsli], $bucket['akhir'][$hurufAkhir])) {
                $bucket['belum_final']++;

                return;
            }

            $bucket['asli'][$hurufAsli]++;
            $bucket['akhir'][$hurufAkhir]++;
            $bucket['total']++;
        };

        foreach ($rekap as $r) {
            $tambah($perusahaan, $r);

            $dep = trim((string) ($r['departemen'] ?? ''));
            if ($dep !== '') {
                $perDepartemen[$dep] ??= $kosong();
                $tambah($perDepartemen[$dep], $r);
            }
        }

        ksort($perDepartemen, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'perusahaan' => $perusahaan,
            'departemen' => $perDepartemen,
        ];
    }

    /**
     * Tambah kunci 'justifikasi' ke tiap baris rekap (dipakai export PDF/Excel, aturannya sama dengan
     * tombol Justifikasi di layar): baris SVP berisi ringkasan sebaran A-D staf departemennya (pimpinan
     * SVP/VP, yang belum final, dan yang belum ada data nilai tidak dihitung); baris lain '-'.
     *
     * @param  Collection<int, array<string, mixed>>  $rekap
     * @return Collection<int, array<string, mixed>>
     */
    public static function tambahJustifikasi(Collection $rekap): Collection
    {
        $svp = fn (array $r): bool => self::jabatanAdalahSvp($r['jabatan'] ?? null);
        $sebaran = [];
        foreach ($rekap as $r) {
            if (User::jabatanAdalahPimpinan($r['jabatan'] ?? null)) {
                continue;
            }
            $dep = $r['departemen'];
            $sebaran[$dep] ??= ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
            $nilaiAkhir = array_key_exists('nilai_akhir', $r) ? $r['nilai_akhir'] : $r['nilai_pak'];
            $kategoriAkhir = $r['kategori_akhir'] ?? $r['kategori'];
            $punyaData = $r['kpi_persen'] !== null || $r['soft_nilai_kkj'] !== null || $r['hard_nilai_kkj'] !== null;
            if ($punyaData && $nilaiAkhir !== null) {
                $sebaran[$dep][$kategoriAkhir['huruf']]++;
            }
        }

        return $rekap->map(function (array $r) use ($svp, $sebaran) {
            $r['justifikasi'] = '-';
            if ($svp($r)) {
                $n = $sebaran[$r['departemen']] ?? ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
                $ringkas = 'A:'.$n['A'].', B:'.$n['B'].', C:'.$n['C'].', D:'.$n['D'];
                $kosong = array_keys(array_filter($n, fn (int $v) => $v === 0));
                $r['justifikasi'] = match (true) {
                    array_sum($n) === 0 => 'Belum ada nilai final',
                    $kosong === [] => 'Lengkap ('.$ringkas.')',
                    default => 'Belum lengkap: tidak ada '.implode(', ', $kosong).' ('.$ringkas.')',
                };
            }

            return $r;
        });
    }
}
