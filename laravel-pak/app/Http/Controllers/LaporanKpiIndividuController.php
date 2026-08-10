<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\KpiScoreCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Laporan rekap capaian KPI Individu semua karyawan, admin-only. */
class LaporanKpiIndividuController extends Controller
{
    public function __construct(private readonly KpiScoreCalculator $calculator) {}

    public function index(): View
    {
        return view('laporan.kpi-individu.index', [
            'periodeAktif' => (int) now()->year,
            'opsiDepartemen' => $this->opsiDepartemen(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $departemen = $request->query('departemen');
        $departemen = ($departemen === 'semua' || $departemen === '' || $departemen === null) ? null : $departemen;

        return response()->json([
            'pesan' => 'berhasil',
            'data' => $this->calculator->rekapSemuaKaryawan($periode, $departemen),
        ]);
    }

    /** Rincian per-KPI (progress bar Q1-Q4) untuk 1 karyawan -- panel detail. */
    public function detail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
        ]);

        $hasil = $this->calculator->rekapDetailKaryawan($validated['nik'], (int) $validated['periode']);

        return response()->json(['pesan' => 'berhasil'] + $hasil);
    }

    /**
     * @return list<string>
     */
    private function opsiDepartemen(): array
    {
        return User::query()
            ->whereNotNull('departemen')
            ->distinct()
            ->orderBy('departemen')
            ->pluck('departemen')
            ->all();
    }
}
