<?php

namespace App\Http\Controllers;

use App\Models\KpiIndividu;
use App\Models\PenilaiSoftComp;
use App\Models\Setting;
use App\Models\User;
use App\Services\KpiScoreCalculator;
use App\Services\TugasPendingCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly KpiScoreCalculator $calculator,
        private readonly TugasPendingCalculator $tugasPending,
    ) {}

    /** Rincian tugas pending untuk dropdown notifikasi bel di navbar (semua role). */
    public function notifikasi(Request $request)
    {
        $user = $request->user();
        $periode = (int) Setting::get('periode_aktif', (string) now()->year);

        return response()->json(['data' => $this->tugasPending->daftarPending($user, $periode)]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $periode = (int) Setting::get('periode_aktif', (string) now()->year);
        $hariTersisaTahunIni = (int) now()->diffInDays(now()->endOfYear());

        if ($user->hasRole('admin')) {
            $totalKaryawanAktif = User::where('aktif', true)->where('akses', '!=', 'admin')->count();
            $karyawanPunyaKpi = KpiIndividu::where('periode', $periode)->distinct('karyawan_id')->count('karyawan_id');
            $softCompTotal = PenilaiSoftComp::where('periode', $periode)->get()
                ->sum(fn ($p) => collect($p->only(PenilaiSoftComp::SLOT_KEYS))->filter()->unique()->count());
            $softCompSelesai = DB::table('penilaian_soft_comp')->where('periode', $periode)->where('tersimpan', 'y')->count();
            $hardCompTotal = DB::table('sesi_ujian_hard')->where('periode', $periode)->count();
            $hardCompSelesai = DB::table('sesi_ujian_hard')->where('periode', $periode)->where('status', 'disimpan')->count();

            return view('dashboard', [
                'periode' => $periode,
                'hariTersisaTahunIni' => $hariTersisaTahunIni,
                'isAtasan' => false,
                'totalKaryawanAktif' => $totalKaryawanAktif,
                'menungguApprovalKpiAdmin' => $this->tugasPending->menungguApprovalKpiAdmin($user, $periode),
                'menungguApprovalPermintaanWaktuHard' => $this->tugasPending->menungguApprovalPermintaanWaktuHard($user),
                'progresPeriode' => [
                    'kpi' => ['selesai' => $karyawanPunyaKpi, 'total' => $totalKaryawanAktif],
                    'softComp' => ['selesai' => $softCompSelesai, 'total' => $softCompTotal],
                    'hardComp' => ['selesai' => $hardCompSelesai, 'total' => $hardCompTotal],
                ],
            ]);
        }

        $kpiSummary = $this->calculator->hitungTotalKaryawan($user->nik, $periode);

        // Rata-rata capaian per kuartal lintas semua KPI, utk widget progress bar 4-segmen di dashboard.
        $kpiCapaianPerKuartal = collect($this->calculator->kuartalWajib(null, $periode))->mapWithKeys(function (string $q) use ($kpiSummary) {
            $nilai = $kpiSummary['items']->pluck('capaian.'.$q)->filter(fn ($v) => $v !== null);
            $rata = $nilai->isEmpty() ? null : round($nilai->avg(), 2);

            return [$q => ['nilai' => $rata, 'warna' => $this->calculator->warnaSegmen($rata)]];
        });

        return view('dashboard', [
            'kpiSummary' => $kpiSummary,
            'kpiCapaianPerKuartal' => $kpiCapaianPerKuartal,
            'periode' => $periode,
            'tugasSoftCompBelumSelesai' => $this->tugasPending->tugasPenilaianSoftCompBelumSelesai($user, $periode),
            'hariTersisaTahunIni' => $hariTersisaTahunIni,
            'isAtasan' => $user->hasRole('atasan'),
            'menungguTargetKpi' => $this->tugasPending->menungguApprovalTargetKpi($user, $periode),
            'menungguCapaian' => $this->tugasPending->menungguPenilaianCapaian($user, $periode),
            'menungguApprovalPermintaanWaktuHard' => $this->tugasPending->menungguApprovalPermintaanWaktuHard($user),
            'periodeJustifikasiSvp' => $this->tugasPending->periodeJustifikasiSvp($user),
            'periodeJustifikasiDireksi' => $this->tugasPending->periodeJustifikasiDireksi($user),
        ]);
    }
}
