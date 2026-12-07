<?php

namespace App\Services;

use App\Models\AtasanKaryawan;
use App\Models\User;

/**
 * Satu sumber kebenaran untuk rantai reviewer capaian kuartal: karyawan (A) -> atasan
 * langsung (B, dari atasan_karyawan) -> atasan dari B (C, query atasan_karyawan lagi
 * pakai nik B sbg karyawan_nik) -> admin. Dipakai KpiIndividuController (tampilan ke A),
 * PenilaianCapaianController (aksi B), dan Admin\PenilaianCapaianApprovalController (aksi C & admin).
 */
class PenilaianCapaianResolver
{
    public function atasanLangsung(string $karyawanNik, int $periode): ?string
    {
        return AtasanKaryawan::where('karyawan_nik', $karyawanNik)->where('periode', $periode)->value('atasan_nik');
    }

    public function atasanDariAtasan(string $atasanNik, int $periode): ?string
    {
        return AtasanKaryawan::where('karyawan_nik', $atasanNik)->where('periode', $periode)->value('atasan_nik');
    }

    /** NIK semua karyawan yang atasan langsungnya termasuk daftar $atasanNiks (dipakai C melihat capaian tim B). */
    public function karyawanDenganAtasanTermasuk(array $atasanNiks, int $periode): array
    {
        return AtasanKaryawan::whereIn('atasan_nik', $atasanNiks)->where('periode', $periode)->pluck('karyawan_nik')->all();
    }

    /**
     * Label status + nama reviewer yang sedang pegang, ditampilkan ke karyawan (A) supaya
     * tau progresnya real-time -- bukan status generik "Menunggu Atasan" tanpa konteks siapa.
     *
     * @return array{label: string, nama_reviewer_aktif: ?string}
     */
    public function labelUntukKaryawan(string $statusPenilaian, string $karyawanNik, int $periode, ?string $dinilaiOleh, ?string $dikembalikanOleh, ?int $skorFinal): array
    {
        $namaAtasan = fn (?string $nik) => $nik ? (User::firstWhere('nik', $nik)->nama ?? $nik) : null;

        return match ($statusPenilaian) {
            'draft' => ['label' => 'Draft — belum dikirim', 'nama_reviewer_aktif' => null],
            'belum_dinilai' => ['label' => 'Belum Dinilai', 'nama_reviewer_aktif' => null],
            'menunggu_atasan_1' => (function () use ($karyawanNik, $periode, $namaAtasan) {
                $nama = $namaAtasan($this->atasanLangsung($karyawanNik, $periode));

                return ['label' => $nama ? "Sedang direview oleh {$nama}" : 'Sedang direview oleh atasan Anda', 'nama_reviewer_aktif' => $nama];
            })(),
            'dikembalikan' => (function () use ($dikembalikanOleh, $namaAtasan) {
                $nama = $namaAtasan($dikembalikanOleh);

                return ['label' => $nama ? "Dikembalikan oleh {$nama} — perlu direvisi" : 'Dikembalikan — perlu direvisi', 'nama_reviewer_aktif' => $nama];
            })(),
            'menunggu_atasan_2' => (function () use ($dinilaiOleh, $periode, $namaAtasan) {
                $nama = $dinilaiOleh ? $namaAtasan($this->atasanDariAtasan($dinilaiOleh, $periode)) : null;

                return ['label' => $nama ? "Sedang direview oleh {$nama}" : 'Sedang direview oleh atasan berikutnya', 'nama_reviewer_aktif' => $nama];
            })(),
            'menunggu_admin' => ['label' => 'Sedang direview oleh Admin', 'nama_reviewer_aktif' => 'Admin'],
            'disetujui' => ['label' => "Disetujui — skor final: {$skorFinal}", 'nama_reviewer_aktif' => null],
            default => ['label' => '-', 'nama_reviewer_aktif' => null],
        };
    }
}
