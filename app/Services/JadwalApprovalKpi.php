<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * "Musim" approval target KPI: 3 rentang tanggal independen (atasan 1, atasan 2, admin)
 * yang menentukan kapan tombol approve/reject masing-masing tier aktif. Gate saja (tombol
 * nonaktif di luar jadwal) -- TIDAK ada auto-transisi status saat jadwal berakhir, KPI yang
 * belum diproses tetap menunggu.
 *
 * Pola sama dgn JadwalUjianHardController: reuse tabel `settings` (Setting::get/set),
 * tanpa tabel/migration baru. Beda dari situ: cuma tanggal (tanpa jam harian), dan 3
 * pasang rentang independen bukan 1.
 */
class JadwalApprovalKpi
{
    private const TIER_KEYS = [
        'atasan1' => ['kpi_musim_atasan1_tgl_mulai', 'kpi_musim_atasan1_tgl_berakhir'],
        'atasan2' => ['kpi_musim_atasan2_tgl_mulai', 'kpi_musim_atasan2_tgl_berakhir'],
        'admin' => ['kpi_musim_admin_tgl_mulai', 'kpi_musim_admin_tgl_berakhir'],
    ];

    /**
     * @return array{tgl_mulai: ?string, tgl_berakhir: ?string}
     */
    public function jadwal(string $tier): array
    {
        [$keyMulai, $keyBerakhir] = self::TIER_KEYS[$tier];

        return [
            'tgl_mulai' => Setting::get($keyMulai),
            'tgl_berakhir' => Setting::get($keyBerakhir),
        ];
    }

    /**
     * @return array<string, array{tgl_mulai: ?string, tgl_berakhir: ?string}>
     */
    public function semuaJadwal(): array
    {
        return [
            'atasan1' => $this->jadwal('atasan1'),
            'atasan2' => $this->jadwal('atasan2'),
            'admin' => $this->jadwal('admin'),
        ];
    }

    public function simpan(string $tier, string $tglMulai, string $tglBerakhir): void
    {
        [$keyMulai, $keyBerakhir] = self::TIER_KEYS[$tier];

        Setting::set($keyMulai, $tglMulai);
        Setting::set($keyBerakhir, $tglBerakhir);
    }

    public function sedangTerbuka(string $tier): bool
    {
        return $this->alasanTertutup($tier) === null;
    }

    /**
     * Kosong (belum diatur admin) dianggap TERBUKA -- supaya alur tidak macet total sebelum
     * admin sempat mengatur jadwal pertama kali (perilaku lama, tanpa jadwal, tetap jalan).
     */
    public function alasanTertutup(string $tier): ?string
    {
        $jadwal = $this->jadwal($tier);

        if (! $jadwal['tgl_mulai'] || ! $jadwal['tgl_berakhir']) {
            return null;
        }

        $hariIni = now()->toDateString();
        $label = ['atasan1' => 'atasan (tahap 1)', 'atasan2' => 'atasan dari atasan (tahap 2)', 'admin' => 'admin'][$tier];

        if ($hariIni < $jadwal['tgl_mulai']) {
            return "Belum musim approval {$label}, mulai ".Carbon::parse($jadwal['tgl_mulai'])->translatedFormat('d F Y').'.';
        }

        if ($hariIni > $jadwal['tgl_berakhir']) {
            return "Musim approval {$label} sudah berakhir (".Carbon::parse($jadwal['tgl_berakhir'])->translatedFormat('d F Y').').';
        }

        return null;
    }
}
