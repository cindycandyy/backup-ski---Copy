<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\KpiScoreCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Dashboard capaian KPI per departemen & individu, khusus Direktur/Direktur Utama. */
class DirekturDashboardController extends Controller
{
    public function __construct(private readonly KpiScoreCalculator $calculator) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->loadMissing('jabatanRef')->isDirektur(), 404);

        return view('direktur.dashboard', [
            'periode' => (int) Setting::get('periode_aktif', (string) now()->year),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        abort_unless($request->user()->loadMissing('jabatanRef')->isDirektur(), 404);
        $periode = (int) Setting::get('periode_aktif', (string) now()->year);

        return response()->json([
            'pesan' => 'berhasil',
            'departemen' => $this->calculator->rekapPerDepartemen($periode),
        ]);
    }

    public function detailDepartemen(Request $request): JsonResponse
    {
        abort_unless($request->user()->loadMissing('jabatanRef')->isDirektur(), 404);
        $validated = $request->validate(['departemen' => ['required', 'string']]);
        $periode = (int) Setting::get('periode_aktif', (string) now()->year);

        return response()->json([
            'pesan' => 'berhasil',
            'data' => $this->calculator->rekapSemuaKaryawan($periode, $validated['departemen']),
        ]);
    }
}
