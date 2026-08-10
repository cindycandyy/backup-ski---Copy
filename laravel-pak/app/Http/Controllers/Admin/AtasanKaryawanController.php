<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanAtasanKaryawanRequest;
use App\Models\AtasanKaryawan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin: CRUD assignment atasan->karyawan per periode. Pola sama persis MenilaiSkiController. */
class AtasanKaryawanController extends Controller
{
    public function index(): View
    {
        return view('master-data.atasan-karyawan.index');
    }

    public function data(): JsonResponse
    {
        $data = AtasanKaryawan::orderByDesc('periode')->orderBy('id')->get()->map(function (AtasanKaryawan $a) {
            $atasan = User::firstWhere('nik', $a->atasan_nik);
            $karyawan = User::firstWhere('nik', $a->karyawan_nik);

            return [
                'id' => $a->id,
                'periode' => $a->periode,
                'atasan_nik' => $a->atasan_nik,
                'atasan_nama' => $atasan->nama ?? '-',
                'karyawan_nik' => $a->karyawan_nik,
                'karyawan_nama' => $karyawan->nama ?? '-',
                'departemen' => $karyawan->departemen ?? '-',
            ];
        });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function getOpsiAtasan(): JsonResponse
    {
        $atasan = User::where('akses', 'atasan')->where('aktif', true)->orderBy('nama')->get(['nik', 'nama']);
        $karyawan = User::where('akses', 'user')->where('aktif', true)->orderBy('nama')->get(['nik', 'nama']);

        return response()->json([
            'status' => 'ok',
            'atasan' => $atasan,
            'karyawan' => $karyawan,
        ]);
    }

    public function store(SimpanAtasanKaryawanRequest $request): JsonResponse
    {
        $row = AtasanKaryawan::create($request->validated());

        return response()->json(['pesan' => 'berhasil', 'id' => $row->id]);
    }

    public function update(SimpanAtasanKaryawanRequest $request, AtasanKaryawan $atasanKaryawan): JsonResponse
    {
        $atasanKaryawan->update($request->validated());

        return response()->json(['pesan' => 'berhasil', 'id' => $atasanKaryawan->id]);
    }

    public function destroy(Request $request, AtasanKaryawan $atasanKaryawan): JsonResponse
    {
        $atasanKaryawan->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
