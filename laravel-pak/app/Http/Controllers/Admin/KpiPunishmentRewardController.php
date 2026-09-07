<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KpiPunishmentReward;
use App\Models\Setting;
use App\Services\KpiScoreCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Punishment/Reward KPI -- admin bisa mengurangi/menambah pencapaian KPI akhir karyawan
 * (per poin persen, bukan perkalian) untuk 1 periode, berlaku ke 1 karyawan atau semua
 * karyawan. Satu record aktif per karyawan(/semua)+periode -- pemberian baru MENIMPA yang
 * lama (bukan menumpuk), lihat unique index di migration. Diterapkan di
 * KpiScoreCalculator::hitungTotalKaryawan(). UI-nya tab "Punishment/Reward" di halaman
 * Laporan KPI Individu (resources/views/laporan/kpi-individu/index.blade.php), bukan
 * halaman tersendiri.
 */
class KpiPunishmentRewardController extends Controller
{
    public function __construct(private readonly KpiScoreCalculator $calculator) {}

    public function data(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', Setting::get('periode_aktif', (string) now()->year));

        $data = $this->calculator->rekapSemuaKaryawan($periode)->map(function (array $r) {
            $pr = $r['punishment_reward'];

            return [
                'nik' => $r['nik'],
                'nama' => $r['nama'],
                'jabatan' => $r['jabatan'],
                'departemen' => $r['departemen'],
                'total_bobot' => $r['total_bobot'],
                'total_pencapaian' => $r['total_pencapaian'],
                'tipe' => $pr?->tipe,
                'persen' => $pr?->persen,
                'alasan' => $pr?->alasan,
                'berlaku_semua' => $pr?->karyawan_id === null && $pr !== null,
            ];
        });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'periode' => ['required', 'digits:4'],
            'nik' => ['nullable', 'string', 'max:20', 'exists:users,nik'],
            'tipe' => ['required', 'in:punishment,reward'],
            'persen' => ['required', 'integer', 'min:1', 'max:100'],
            'alasan' => ['nullable', 'string', 'max:1000'],
        ]);

        $pr = KpiPunishmentReward::updateOrCreate(
            ['karyawan_id' => $validated['nik'] ?? null, 'periode' => $validated['periode']],
            [
                'tipe' => $validated['tipe'],
                'persen' => $validated['persen'],
                'alasan' => $validated['alasan'] ?? null,
                'diberikan_oleh' => $request->user()->nik,
            ]
        );

        return response()->json(['pesan' => 'berhasil', 'id' => $pr->id]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'periode' => ['required', 'digits:4'],
            'nik' => ['nullable', 'string', 'max:20'],
        ]);

        KpiPunishmentReward::where('periode', $validated['periode'])
            ->where('karyawan_id', $validated['nik'] ?? null)
            ->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
