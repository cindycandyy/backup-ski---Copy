<?php

namespace App\Http\Controllers;

use App\Models\BoundaryIndicator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BoundaryIndicatorController extends Controller
{
    /** Port getBoundaryIndicator.php -- list 9 indikator + status per karyawan, JSON. */
    public function data(Request $request): JsonResponse
    {
        $nik = $request->user()->nik;
        $periode = (int) $request->query('periode', now()->year);

        $data = BoundaryIndicator::aktif()
            ->with(['statusKaryawan' => function ($q) use ($nik, $periode) {
                $q->where('karyawan_id', $nik)->where('periode', $periode);
            }])
            ->orderBy('urutan')
            ->get()
            ->map(function (BoundaryIndicator $bi) {
                return [
                    'id' => $bi->id,
                    'nama' => $bi->nama,
                    'reward_punishment' => $bi->reward_punishment,
                    'keterangan' => $bi->keterangan,
                    'status' => $bi->statusKaryawan->first()->status ?? 'Belum Dinilai',
                ];
            });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }
}
