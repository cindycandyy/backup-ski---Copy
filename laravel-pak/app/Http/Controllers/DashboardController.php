<?php

namespace App\Http\Controllers;

use App\Models\MenilaiSki;
use App\Models\PenilaianSki;
use App\Models\Setting;
use App\Services\KpiScoreCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly KpiScoreCalculator $calculator)
    {
    }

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

        $tugasBelumSelesai = MenilaiSki::where('penilai', $user->nik)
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

        $isApprover = MenilaiSki::where('approver', $user->nik)->where('periode', $periode)->exists();

        $menungguVerifikasi = 0;
        if ($isApprover) {
            $menungguVerifikasi = MenilaiSki::where('approver', $user->nik)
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

        $hariTersisaTahunIni = (int) now()->diffInDays(now()->endOfYear());

        return view('dashboard', [
            'kpiSummary' => $kpiSummary,
            'kpiCapaianPerKuartal' => $kpiCapaianPerKuartal,
            'periode' => $periode,
            'tugasBelumSelesai' => $tugasBelumSelesai,
            'isApprover' => $isApprover,
            'menungguVerifikasi' => $menungguVerifikasi,
            'hariTersisaTahunIni' => $hariTersisaTahunIni,
        ]);
    }
}
