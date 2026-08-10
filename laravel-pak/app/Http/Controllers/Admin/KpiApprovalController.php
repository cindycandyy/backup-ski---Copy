<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KpiIndividu;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Admin: gate akhir approval KPI Individu (setelah disetujui atasan). */
class KpiApprovalController extends Controller
{
    public function dataPending(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);

        $data = KpiIndividu::where('periode', $periode)
            ->where('status_approval', 'menunggu_admin')
            ->orderBy('karyawan_id')
            ->orderBy('id')
            ->get()
            ->map(function (KpiIndividu $kpi) {
                $pegawai = User::firstWhere('nik', $kpi->karyawan_id);

                return [
                    'id' => $kpi->id,
                    'karyawan_nik' => $kpi->karyawan_id,
                    'karyawan_nama' => $pegawai->nama ?? '-',
                    'nama' => $kpi->nama,
                    'target' => $kpi->target,
                    'bobot' => (float) $kpi->bobot,
                    'skor_atasan' => $kpi->skor_atasan,
                    'definisi' => $kpi->definisi,
                    'tujuan_kpi' => $kpi->tujuan_kpi,
                    'formula_penilaian' => $kpi->formula_penilaian,
                ];
            });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function approve(KpiIndividu $kpi): JsonResponse
    {
        $kpi->update(['status_approval' => 'aktif']);

        return response()->json(['pesan' => 'berhasil']);
    }

    public function reject(Request $request, KpiIndividu $kpi): JsonResponse
    {
        $validated = $request->validate([
            'catatan_penolakan' => ['required', 'string', 'max:1000'],
        ]);

        $kpi->update([
            'status_approval' => 'ditolak',
            'catatan_penolakan' => $validated['catatan_penolakan'],
            'ditolak_oleh' => $request->user()->nik,
        ]);

        return response()->json(['pesan' => 'berhasil']);
    }
}
