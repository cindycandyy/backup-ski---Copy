<?php

namespace App\Services;

/**
 * Rata-rata nilai penilai dengan pembuangan outlier.
 * Port dari filterOutlier.php:2 `hitungRataTanpaOutlier()`.
 *
 * Dipakai modul Soft Competency (KKJ): satu pegawai dinilai beberapa penilai
 * untuk tiap soal, nilai ekstrem dibuang sebelum dirata-rata.
 *
 * Mengembalikan float MENTAH tanpa round() -- nilainya adalah nilai ANTARA yang
 * di sistem lama langsung dibagi std lalu dikali 4 (fungsiNilai.php:17), jadi
 * pembulatan di sini akan menumpuk ke hasil akhir. Pembulatan 2 desimal
 * dilakukan di lapisan tampilan, sama seperti KpiScoreCalculator.
 */
class OutlierCalculator
{
    /**
     * Jumlah penilai minimal sebelum outlier mulai dibuang. Di bawah ini datanya
     * terlalu sedikit untuk kuartil yang bermakna, jadi semua nilai dipakai apa
     * adanya. Dipertahankan dari sistem lama (filterOutlier.php:9) dan
     * dikonfirmasi ke pengguna: aturan ini memang dikehendaki.
     */
    private const MIN_PENILAI_UNTUK_TRIM = 4;

    /** Pengali IQR standar (Tukey) saat penilai TIDAK bulat sepakat. Sama dengan sistem lama. */
    private const PENGALI_IQR = 1.5;

    /**
     * Batas toleransi saat IQR = 0, yaitu saat mayoritas penilai memberi nilai
     * SAMA PERSIS.
     *
     * PERBAIKAN dari sistem lama: filterOutlier.php:17-18 memakai +-2. Skala
     * penilaian cuma 1-4 (`jawaban_soft_comp.bobot`), sehingga rentang +-2 lebih
     * lebar dari skalanya sendiri dan TIDAK PERNAH membuang apa pun --
     * [3,3,3,3,4] menghasilkan 3.2, persis sama dengan rata-rata biasa. Aturan
     * outliernya jadi tidak berfungsi. +-1 pun masih meloloskan semuanya (batas 2..4).
     *
     * Diubah ke 0.5 atas keputusan pengguna: pada skala bilangan bulat 1-4, +-0.5
     * berarti "kalau penilai sudah bulat sepakat, nilai yang menyimpang dibuang".
     * [3,3,3,3,4] -> 3.0. Aturan 1.5*IQR untuk kasus tidak sepakat tidak diubah.
     */
    private const TOLERANSI_SAAT_SERAGAM = 0.5;

    /**
     * @param  array<int|string, int|float|string|null>  $nilai  nilai mentah tiap penilai
     */
    public function rataTanpaOutlier(array $nilai): float
    {
        $nilai = $this->nilaiSah($nilai);
        $n = count($nilai);

        if ($n === 0) {
            return 0.0;
        }

        if ($n < self::MIN_PENILAI_UNTUK_TRIM) {
            return array_sum($nilai) / $n;
        }

        [$bawah, $atas] = $this->batas($nilai);
        $dipakai = array_filter($nilai, fn (float $v) => $v >= $bawah && $v <= $atas);

        return count($dipakai) > 0 ? array_sum($dipakai) / count($dipakai) : 0.0;
    }

    /**
     * Buang nilai yang bukan penilaian: null, string kosong, dan <= 0.
     * Nilai 0 berarti "penilai tidak menilai", bukan "diberi nilai nol", jadi
     * tidak boleh ikut jadi pembagi. Dikonfirmasi ke pengguna.
     * Sama seperti idiom skip-nol di HasilPenilaianSkiQuery.php:43-51.
     *
     * @param  array<int|string, int|float|string|null>  $nilai
     * @return list<float> terurut menaik, siap dikuartilkan
     */
    private function nilaiSah(array $nilai): array
    {
        $sah = array_map(
            fn ($v) => (float) $v,
            array_filter($nilai, fn ($v) => $v !== null && $v !== '' && $v > 0)
        );
        sort($sah);

        return array_values($sah);
    }

    /**
     * Batas bawah & atas nilai yang masih dianggap wajar.
     *
     * @param  list<float>  $nilai  sudah terurut, minimal 4 elemen
     * @return array{float, float}
     */
    private function batas(array $nilai): array
    {
        $n = count($nilai);
        $q1 = $nilai[(int) floor(($n - 1) * 0.25)];
        $q3 = $nilai[(int) floor(($n - 1) * 0.75)];
        $iqr = $q3 - $q1;

        $toleransi = $iqr == 0.0
            ? self::TOLERANSI_SAAT_SERAGAM
            : self::PENGALI_IQR * $iqr;

        return [$q1 - $toleransi, $q3 + $toleransi];
    }
}
