<?php

namespace App\Services;

use App\Models\AtasanKaryawan;
use App\Models\JustifikasiDibuka;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\PenilaiSoftComp;
use App\Models\PenilaianSoftComp;
use App\Models\PermintaanWaktuHard;
use App\Models\User;

/**
 * Hitung jumlah "tugas pending" milik satu user, lintas modul Soft Comp & KPI -- dipakai
 * dashboard DAN badge notifikasi di layout (View::composer), supaya query dan definisi
 * "pending" hanya didefinisikan sekali (sebelumnya duplikat kalau ditaruh langsung di kedua
 * tempat). Modul SKI (review 360 lama) sudah dihapus, digantikan KPI Individu.
 */
class TugasPendingCalculator
{
    /** Jumlah tugas penilaian Soft Competency yang ditugaskan ke user sbg penilai (slot penilai_1..8), tapi belum tersimpan final. */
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
            ->count()
            + app(PilihanPenilaiSoftComp::class)->sisa($user, $periode);
    }

    /**
     * Karyawan unik yang usulan target KPI-nya menunggu user ini (reviewer 1 maupun 2).
     * SINKRONKAN dengan AtasanKpiController::dataPending() dan
     * AtasanKpiApprovalController::dataPendingAtasan2() kalau logic rantai berubah.
     */
    public function menungguApprovalTargetKpi(User $user, int $periode): int
    {
        if (! $user->hasRole('atasan')) {
            return 0;
        }

        [$langsung, $tidakLangsung] = $this->rantaiBawahan($user, $periode);
        $kpi = fn ($niks, string $status) => KpiIndividu::whereIn('karyawan_id', $niks)
            ->where('periode', $periode)->where('status_approval', $status)->pluck('karyawan_id');

        return $kpi($langsung, 'menunggu_atasan')
            ->merge($kpi($tidakLangsung, 'menunggu_atasan_2'))
            ->unique()->count();
    }

    /** Karyawan unik yang capaian/evidence-nya menunggu dinilai atau disetujui user ini. */
    public function menungguPenilaianCapaian(User $user, int $periode): int
    {
        if (! $user->hasRole('atasan')) {
            return 0;
        }

        [$langsung, $tidakLangsung] = $this->rantaiBawahan($user, $periode);
        $capaian = fn ($niks, string $status) => KpiCapaianKuartal::where('status_penilaian', $status)
            ->whereHas('kpiIndividu', fn ($q) => $q->whereIn('karyawan_id', $niks)->where('periode', $periode))
            ->with('kpiIndividu:id,karyawan_id')->get()->pluck('kpiIndividu.karyawan_id');

        return $capaian($langsung, 'menunggu_atasan_1')
            ->merge($capaian($tidakLangsung, 'menunggu_atasan_2'))
            ->unique()->count();
    }

    /** [NIK bawahan langsung, NIK bawahan dari bawahan] */
    private function rantaiBawahan(User $user, int $periode): array
    {
        $langsung = AtasanKaryawan::where('atasan_nik', $user->nik)->where('periode', $periode)->pluck('karyawan_nik');

        return [$langsung, AtasanKaryawan::whereIn('atasan_nik', $langsung)->where('periode', $periode)->pluck('karyawan_nik')];
    }

    /** Jumlah pengajuan jam ujian Hard Comp yang menunggu approval admin. */
    public function menungguApprovalPermintaanWaktuHard(User $user): int
    {
        if (! $user->hasRole('admin')) {
            return 0;
        }

        return PermintaanWaktuHard::where('status', 'menunggu')->count();
    }

    /** Jumlah usulan KPI Individu (lintas semua karyawan) yang menunggu approval final admin. */
    public function menungguApprovalKpiAdmin(User $user, int $periode): int
    {
        if (! $user->hasRole('admin')) {
            return 0;
        }

        return KpiIndividu::where('periode', $periode)
            ->where('status_approval', 'menunggu_admin')
            ->count();
    }

    /** Daftar periode tugas justifikasi Nilai PAK yang dibuka admin untuk SVP ini dan belum selesai (terbaru dulu). */
    public function periodeJustifikasiSvp(User $user): array
    {
        if (! $user->adalahSvp()) {
            return [];
        }

        return JustifikasiDibuka::where('jenis', JustifikasiDibuka::JENIS_STAF)
            ->where('nik_svp', $user->nik)
            ->whereNull('selesai_at')
            ->orderByDesc('periode')
            ->pluck('periode')
            ->map(fn ($p) => (int) $p)
            ->values()
            ->all();
    }

    /** Jumlah periode tugas justifikasi Nilai PAK yang dibuka admin untuk SVP ini. */
    public function menungguJustifikasiSvp(User $user): int
    {
        return count($this->periodeJustifikasiSvp($user));
    }

    /** Daftar periode tugas justifikasi SVP & VP yang dibuka admin untuk Direksi dan belum selesai (terbaru dulu). */
    public function periodeJustifikasiDireksi(User $user): array
    {
        if (! $user->adalahDireksi()) {
            return [];
        }

        return JustifikasiDibuka::where('jenis', JustifikasiDibuka::JENIS_PIMPINAN)
            ->where('nik_svp', JustifikasiDibuka::NIK_PIMPINAN)
            ->whereNull('selesai_at')
            ->orderByDesc('periode')
            ->pluck('periode')
            ->map(fn ($p) => (int) $p)
            ->values()
            ->all();
    }

    /** Jumlah periode tugas justifikasi SVP & VP yang dibuka admin untuk Direksi. */
    public function menungguJustifikasiDireksi(User $user): int
    {
        return count($this->periodeJustifikasiDireksi($user));
    }

    /** Total gabungan semua tugas pending -- dipakai badge notifikasi global di layout. */
    public function totalPending(User $user, int $periode): int
    {
        return $this->tugasPenilaianSoftCompBelumSelesai($user, $periode)
            + $this->menungguApprovalTargetKpi($user, $periode)
            + $this->menungguPenilaianCapaian($user, $periode)
            + $this->menungguApprovalPermintaanWaktuHard($user)
            + $this->menungguApprovalKpiAdmin($user, $periode)
            + $this->menungguJustifikasiSvp($user)
            + $this->menungguJustifikasiDireksi($user);
    }

    /**
     * Rincian tugas pending per kategori (hanya yang count > 0) -- dipakai dropdown notifikasi
     * bel di navbar, supaya isi dropdown SAMA PERSIS dgn angka totalPending() (satu sumber).
     *
     * @return list<array{label: string, deskripsi: string, jumlah: int, ikon: string, route: string}>
     */
    public function daftarPending(User $user, int $periode): array
    {
        $item = fn (string $label, string $deskripsi, int $jumlah, string $ikon, string $route) => [
            'label' => $label,
            'deskripsi' => $deskripsi,
            'jumlah' => $jumlah,
            'ikon' => $ikon,
            'route' => $route,
        ];

        $daftar = [
            $item(
                'Soft Comp',
                'penilaian rekan kerja belum Anda selesaikan',
                $this->tugasPenilaianSoftCompBelumSelesai($user, $periode),
                'ChartLine',
                route('soft-comp.penilaian.index')
            ),
            $item(
                'Approve KPI Karyawan',
                'karyawan mengirim usulan target KPI, menunggu persetujuan Anda',
                $this->menungguApprovalTargetKpi($user, $periode),
                'ShieldCheck',
                route('atasan.kpi.index', ['jenis' => 'target'])
            ),
            $item(
                'Menilai KPI Karyawan',
                'karyawan mengunggah capaian, menunggu penilaian Anda',
                $this->menungguPenilaianCapaian($user, $periode),
                'FilePen',
                route('atasan.kpi.index', ['jenis' => 'capaian'])
            ),
            $item(
                'Permintaan Waktu Ujian',
                'pengajuan jam ujian khusus menunggu persetujuan Anda',
                $this->menungguApprovalPermintaanWaktuHard($user),
                'Clock',
                route('hard-comp.permintaan-waktu.index')
            ),
            $item(
                'Approval KPI Admin',
                'usulan KPI karyawan menunggu persetujuan akhir Anda',
                $this->menungguApprovalKpiAdmin($user, $periode),
                'ChartColumn',
                route('laporan.kpi.index')
            ),
        ];

        foreach ($this->periodeJustifikasiSvp($user) as $periodeJustifikasi) {
            $daftar[] = [
                'label' => 'Justifikasi Nilai PAK',
                'deskripsi' => "Admin meminta justifikasi nilai PAK periode {$periodeJustifikasi}",
                'jumlah' => 1,
                'tanpa_angka' => true,
                'ikon' => 'Trophy',
                'route' => route('justifikasi.index', ['periode' => $periodeJustifikasi]),
            ];
        }

        foreach ($this->periodeJustifikasiDireksi($user) as $periodeJustifikasi) {
            $daftar[] = [
                'label' => 'Justifikasi SVP & VP',
                'deskripsi' => "Admin meminta justifikasi nilai PAK SVP & VP periode {$periodeJustifikasi}",
                'jumlah' => 1,
                'tanpa_angka' => true,
                'ikon' => 'Trophy',
                'route' => route('justifikasi.direksi.index', ['periode' => $periodeJustifikasi]),
            ];
        }

        return array_values(array_filter($daftar, fn (array $d) => $d['jumlah'] > 0));
    }
}
