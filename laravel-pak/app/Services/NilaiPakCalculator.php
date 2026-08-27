<?php

namespace App\Services;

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
     *   nilai_pak: float, kategori: array{huruf: string, label: string, warna: string}
     * }
     */
    public function hitungSatuKaryawan(string $nik, int $periode): array
    {
        $kpi = $this->kpiCalculator->hitungTotalKaryawan($nik, $periode);
        $kpiPersen = $kpi['total_bobot'] > 0 ? ($kpi['total_pencapaian'] / $kpi['total_bobot']) * 100 : null;
        $kpiSkala4 = $kpiPersen !== null ? min(self::SKALA_AKHIR, ($kpiPersen / 100) * self::SKALA_AKHIR) : 0.0;
        $kpiKontribusi = round($kpiSkala4 * self::BOBOT_KPI, 2);

        $soft = $this->softCalculator->nilaiAkhir($nik, $periode);
        $softNilaiKkj = $soft['nilai_kkj'] ?? null;
        $softSkala4 = $softNilaiKkj !== null ? min(self::SKALA_AKHIR, ($softNilaiKkj / self::SKALA_SOFT_COMP) * self::SKALA_AKHIR) : 0.0;
        $softKontribusi = round($softSkala4 * self::BOBOT_SOFT_COMP, 2);

        $hard = $this->hardQuery->detailPerTipe($nik, $periode);
        $hardNilaiKkj = $hard['items']->isNotEmpty() ? $hard['nilai_kkj'] : null;
        $hardKontribusi = round(($hardNilaiKkj ?? 0.0) * self::BOBOT_HARD_COMP, 2);

        $nilaiPak = round($kpiKontribusi + $softKontribusi + $hardKontribusi, 2);

        return [
            'kpi_persen' => $kpiPersen !== null ? round($kpiPersen, 2) : null,
            'kpi_skala4' => round($kpiSkala4, 2),
            'kpi_kontribusi' => $kpiKontribusi,
            'soft_nilai_kkj' => $softNilaiKkj,
            'soft_skala4' => round($softSkala4, 2),
            'soft_kontribusi' => $softKontribusi,
            'hard_nilai_kkj' => $hardNilaiKkj,
            'hard_kontribusi' => $hardKontribusi,
            'nilai_pak' => $nilaiPak,
            'kategori' => $this->kategori($nilaiPak),
        ];
    }

    /**
     * Rekap Nilai PAK semua karyawan aktif (non-admin) utk 1 periode -- dipakai Laporan
     * Penilaian Gabungan admin. Karyawan yang belum punya data di ketiga komponen tetap
     * ditampilkan (nilai_pak = 0), supaya admin tahu siapa yang belum lengkap datanya --
     * BEDA dari HasilHardCompQuery/SoftKkjScoreCalculator yang sengaja sembunyikan baris
     * tanpa hasil (di sana kontribusi ke Nilai PAK, di sini laporan ringkasan akhir).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rekapSemuaKaryawan(int $periode, ?string $departemen = null): Collection
    {
        $karyawanList = User::where('aktif', true)->where('akses', '!=', 'admin')
            ->when($departemen, fn ($q, $dep) => $q->where('departemen', $dep))
            ->orderBy('nama')
            ->get(['nik', 'nama', 'jabatan', 'departemen']);

        return $karyawanList
            ->map(function (User $u) use ($periode) {
                $hasil = $this->hitungSatuKaryawan($u->nik, $periode);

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
    public function kategori(float $nilaiPak): array
    {
        return match (true) {
            $nilaiPak > 3.6 => ['huruf' => 'A', 'label' => 'Sangat Baik', 'warna' => 'success'],
            $nilaiPak > 3.2 => ['huruf' => 'B', 'label' => 'Baik', 'warna' => 'primary'],
            $nilaiPak > 2.8 => ['huruf' => 'C', 'label' => 'Sedang', 'warna' => 'warning'],
            default => ['huruf' => 'D', 'label' => 'Kurang', 'warna' => 'danger'],
        };
    }
}
