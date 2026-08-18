<?php

namespace App\Services;

use App\Models\AtasanKaryawan;
use App\Models\KpiIndividu;
use App\Models\MenilaiSki;
use App\Models\PenilaiSoftComp;
use App\Models\PenilaianSki;
use App\Models\PenilaianSoftComp;
use App\Models\User;

/**
 * Hitung jumlah "tugas pending" milik satu user, lintas modul SKI, Soft Competency (KKJ),
 * & KPI -- dipakai dashboard DAN badge notifikasi di layout (View::composer), supaya query
 * dan definisi "pending" hanya didefinisikan sekali (sebelumnya duplikat kalau ditaruh
 * langsung di kedua tempat).
 */
class TugasPendingCalculator
{
    /** Jumlah sesi penilaian SKI yang ditugaskan ke user sbg penilai, tapi belum tersimpan final. */
    public function tugasPenilaianBelumSelesai(User $user, int $periode): int
    {
        return MenilaiSki::where('penilai', $user->nik)
            ->where('periode', $periode)
            ->where('nikmenilai', '!=', $user->nik)
            ->get()
            ->filter(function (MenilaiSki $m) use ($periode) {
                $sesi = PenilaianSki::where('nikpenilai', $m->penilai)
                    ->where('nik', $m->nikmenilai)
                    ->where('periode', $periode)
                    ->where('tersimpan', 'y')
                    ->exists();

                return ! $sesi;
            })
            ->count();
    }

    /** Jumlah tugas penilaian Soft Competency (KKJ) yang ditugaskan ke user sbg penilai (slot penilai_1..8), tapi belum tersimpan final. */
    public function tugasPenilaianSoftCompBelumSelesai(User $user, int $periode): int
    {
        return PenilaiSoftComp::where('periode', $periode)
            ->where('nik', '!=', $user->nik)
            ->where(function ($q) use ($user) {
                foreach (PenilaiSoftComp::SLOT_KEYS as $slot) {
                    $q->orWhere($slot, $user->nik);
                }
            })
            ->get()
            ->filter(function (PenilaiSoftComp $p) use ($user, $periode) {
                $sesi = PenilaianSoftComp::where('nikpenilai', $user->nik)
                    ->where('nik', $p->nik)
                    ->where('periode', $periode)
                    ->where('tersimpan', 'y')
                    ->exists();

                return ! $sesi;
            })
            ->count();
    }

    public function apakahApprover(User $user, int $periode): bool
    {
        return MenilaiSki::where('approver', $user->nik)->where('periode', $periode)->exists();
    }

    /** Jumlah sesi penilaian SKI yang sudah tersimpan final penilai, tapi belum diverifikasi approver (user ini). */
    public function menungguVerifikasi(User $user, int $periode): int
    {
        if (! $this->apakahApprover($user, $periode)) {
            return 0;
        }

        return MenilaiSki::where('approver', $user->nik)
            ->where('periode', $periode)
            ->get()
            ->filter(function (MenilaiSki $m) use ($periode) {
                return PenilaianSki::where('nikpenilai', $m->penilai)
                    ->where('nik', $m->nikmenilai)
                    ->where('periode', $periode)
                    ->where('tersimpan', 'y')
                    ->where('verifikasi', 'n')
                    ->exists();
            })
            ->count();
    }

    /** Jumlah usulan KPI Individu tim (Fase 1) yang menunggu persetujuan user ini sbg atasan langsung. */
    public function menungguApprovalKpi(User $user, int $periode): int
    {
        if (! $user->hasRole('atasan')) {
            return 0;
        }

        $karyawanSaya = AtasanKaryawan::where('atasan_nik', $user->nik)->where('periode', $periode)->pluck('karyawan_nik');

        return KpiIndividu::whereIn('karyawan_id', $karyawanSaya)
            ->where('periode', $periode)
            ->where('status_approval', 'menunggu_atasan')
            ->count();
    }

    /** Total gabungan semua tugas pending -- dipakai badge notifikasi global di layout. */
    public function totalPending(User $user, int $periode): int
    {
        return $this->tugasPenilaianBelumSelesai($user, $periode)
            + $this->tugasPenilaianSoftCompBelumSelesai($user, $periode)
            + $this->menungguVerifikasi($user, $periode)
            + $this->menungguApprovalKpi($user, $periode);
    }
}
