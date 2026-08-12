<?php

namespace App\Http\Controllers;

use App\Models\KpiRiwayatApproval;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Riwayat kronologis keputusan approve/reject/kembalikan, dipakai atasan & admin utk lihat jejak sebelum ambil keputusan lanjutan. */
class KpiRiwayatController extends Controller
{
    public function targetKpi(int $kpiIndividuId): JsonResponse
    {
        $data = $this->format(KpiRiwayatApproval::where('kpi_individu_id', $kpiIndividuId));

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function capaian(int $kpiCapaianKuartalId): JsonResponse
    {
        $data = $this->format(KpiRiwayatApproval::where('kpi_capaian_kuartal_id', $kpiCapaianKuartalId));

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    private function format($query)
    {
        return $query->orderBy('created_at')
            ->get()
            ->map(fn (KpiRiwayatApproval $r) => [
                'tingkat' => $r->tingkat,
                'aksi' => $r->aksi,
                'oleh' => $r->oleh,
                'catatan' => $r->catatan,
                'tanggal' => $r->created_at->translatedFormat('d M Y H:i'),
            ]);
    }
}
