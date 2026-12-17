<?php

namespace App\Services;

/**
 * Bobot standar KPI "Laba Bersih" menurut level jabatan.
 * SVP/SPM/Staf Utama 5%, VP/Staf Madya 4%, Staf Muda 3%, Staf Pemula 2%, Pelaksana 1%.
 * Awalan "Pj."/"Pjs." diabaikan. Jabatan di luar daftar (AVP, direksi, dll) -> null (tidak ada aturan).
 */
class BobotLabaBersih
{
    /** Pengecualian per NIK (jabatan di sistem tidak mencerminkan tugasnya), mis. Plt Kabag. */
    public const PENGECUALIAN = ['TP19418' => 4]; // Agung Wicaksono: Plt Kabag

    public static function untukJabatan(?string $jabatan, ?string $nik = null): ?int
    {
        if ($nik !== null && isset(self::PENGECUALIAN[$nik])) {
            return self::PENGECUALIAN[$nik];
        }

        $j = trim(preg_replace('/^Pjs?\.\s*/i', '', (string) $jabatan));

        return match (true) {
            (bool) preg_match('/^(SVP|SPM|Staff?\s+Utama)\b/i', $j) => 5,
            (bool) preg_match('/^(VP|Staff?\s+Madya)\b/i', $j) => 4,
            (bool) preg_match('/^Staff?\s+Muda\b/i', $j) => 3,
            (bool) preg_match('/^Staff?\s+Pemula\b/i', $j) => 2,
            (bool) preg_match('/^Pelaksana\b/i', $j) => 1,
            default => null,
        };
    }

    /** Pesan error kalau KPI "Laba Bersih" bobotnya tidak sesuai aturan jabatan; null kalau sesuai / bukan Laba Bersih / tanpa aturan. */
    public static function pesanKetidaksesuaian(?string $namaKpi, float $bobot, ?string $jabatan, ?string $nik = null): ?string
    {
        $harus = self::untukJabatan($jabatan, $nik);

        if ($harus === null || ! preg_match('/^Laba Bersih/i', trim((string) $namaKpi)) || abs($bobot - $harus) < 0.001) {
            return null;
        }

        return "Bobot KPI Laba Bersih untuk jabatan {$jabatan} harus {$harus}% (sekarang ".rtrim(rtrim(number_format($bobot, 2, '.', ''), '0'), '.').'%).';
    }
}
