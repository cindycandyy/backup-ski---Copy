<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanPenilaiSoftCompRequest;
use App\Models\PenilaiSoftComp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Assignment penilai Soft Competency (s.d. 8 penilai per pegawai per periode) -- port dari
 * layar "Penilaian Pegawai" di sistem lama, HANYA bagian assignment. Form isi nilai & kalkulasi
 * skor (termasuk aturan outlier-filtering) sengaja TIDAK dibangun di sini, menunggu review
 * aturan bisnis Fase 4 (Soft Competency/KKJ) terpisah -- lihat TODO-CODING-LARAVEL.md.
 */
class PenilaiSoftCompController extends Controller
{
    public function index(): View
    {
        return view('master-data.penilai-soft-comp');
    }

    public function data(): JsonResponse
    {
        $penilaiList = PenilaiSoftComp::orderByDesc('periode')->orderBy('id')->get();
        $pegawaiByNik = User::whereIn('nik', $penilaiList->pluck('nik'))->get()->keyBy('nik');

        $data = $penilaiList->map(function (PenilaiSoftComp $p) use ($pegawaiByNik) {
            $dinilai = $pegawaiByNik->get($p->nik);

            return [
                'id' => $p->id,
                'periode' => $p->periode,
                'nik' => $p->nik,
                'nama' => $dinilai->nama ?? '-',
                'departemen' => $dinilai->departemen ?? '-',
                'penilai_1' => $p->penilai_1,
                'penilai_2' => $p->penilai_2,
                'penilai_3' => $p->penilai_3,
                'penilai_4' => $p->penilai_4,
                'penilai_5' => $p->penilai_5,
                'penilai_6' => $p->penilai_6,
                'penilai_7' => $p->penilai_7,
                'penilai_8' => $p->penilai_8,
            ];
        });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function store(SimpanPenilaiSoftCompRequest $request): JsonResponse
    {
        $penilai = PenilaiSoftComp::create($request->validated());

        return response()->json(['pesan' => 'berhasil', 'id' => $penilai->id]);
    }

    public function update(SimpanPenilaiSoftCompRequest $request, PenilaiSoftComp $penilaiSoftComp): JsonResponse
    {
        $penilaiSoftComp->update($request->validated());

        return response()->json(['pesan' => 'berhasil', 'id' => $penilaiSoftComp->id]);
    }

    public function destroy(PenilaiSoftComp $penilaiSoftComp): JsonResponse
    {
        $penilaiSoftComp->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
