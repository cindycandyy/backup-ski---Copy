<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\KpiScoreCalculator;
use App\Services\TugasPendingCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly KpiScoreCalculator $calculator,
        private readonly TugasPendingCalculator $tugasPending,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $periode = (int) Setting::get('periode_aktif', (string) now()->year);

        $kpiSummary = $this->calculator->hitungTotalKaryawan($user->nik, $periode);

        // Rata-rata capaian per kuartal lintas semua KPI, utk widget progress bar 4-segmen di dashboard.
        $kpiCapaianPerKuartal = collect(['Q1', 'Q2', 'Q3', 'Q4'])->mapWithKeys(function (string $q) use ($kpiSummary) {
            $nilai = $kpiSummary['items']->pluck('capaian.'.$q)->filter(fn ($v) => $v !== null);
            $rata = $nilai->isEmpty() ? null : round($nilai->avg(), 2);

            return [$q => ['nilai' => $rata, 'warna' => $this->calculator->warnaSegmen($rata)]];
        });

        $hariTersisaTahunIni = (int) now()->diffInDays(now()->endOfYear());

        return view('dashboard', [
            'kpiSummary' => $kpiSummary,
            'kpiCapaianPerKuartal' => $kpiCapaianPerKuartal,
            'periode' => $periode,
            'tugasBelumSelesai' => $this->tugasPending->tugasPenilaianBelumSelesai($user, $periode),
            'tugasSoftCompBelumSelesai' => $this->tugasPending->tugasPenilaianSoftCompBelumSelesai($user, $periode),
            'isApprover' => $this->tugasPending->apakahApprover($user, $periode),
            'menungguVerifikasi' => $this->tugasPending->menungguVerifikasi($user, $periode),
            'hariTersisaTahunIni' => $hariTersisaTahunIni,
            'isAtasan' => $user->hasRole('atasan'),
            'menungguApprovalSaya' => $this->tugasPending->menungguApprovalKpi($user, $periode),
        ]);
    }
}
