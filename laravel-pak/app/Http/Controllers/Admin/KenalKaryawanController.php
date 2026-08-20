<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanKenalKaryawanRequest;
use App\Models\KenalKaryawan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Admin: CRUD relasi "kenal" antar 2 karyawan -- syarat eligibility penilai Soft Comp saat
 * lintas departemen/direktorat. Sama departemen otomatis eligible, tidak perlu dicatat di sini
 * (lihat KenalKaryawan::kenal()).
 */
class KenalKaryawanController extends Controller
{
    public function index(): View
    {
        return view('master-data.kenal-karyawan.index');
    }

    public function data(): JsonResponse
    {
        $data = KenalKaryawan::orderByDesc('id')->get()->map(function (KenalKaryawan $k) {
            $a = User::firstWhere('nik', $k->nik_a);
            $b = User::firstWhere('nik', $k->nik_b);

            return [
                'id' => $k->id,
                'nik_a' => $k->nik_a,
                'nama_a' => $a->nama ?? '-',
                'departemen_a' => $a->departemen ?? '-',
                'nik_b' => $k->nik_b,
                'nama_b' => $b->nama ?? '-',
                'departemen_b' => $b->departemen ?? '-',
            ];
        });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function getOpsiKaryawan(): JsonResponse
    {
        $karyawan = User::where('aktif', true)->orderBy('nama')->get(['nik', 'nama']);

        return response()->json(['status' => 'ok', 'karyawan' => $karyawan]);
    }

    /**
     * Daftar karyawan yang eligible jadi penilai untuk $nik (dipakai admin saat assign/ganti
     * penilai Soft Comp -- lihat KenalKaryawan::kenal() utk aturan eligibility-nya).
     */
    public function eligible(string $nik): JsonResponse
    {
        $target = User::where('nik', $nik)->first(['nik', 'nama']);

        if (! $target) {
            return response()->json(['status' => 'not_found'], 404);
        }

        $eligible = User::where('aktif', true)
            ->where('nik', '!=', $nik)
            ->orderBy('nama')
            ->get(['nik', 'nama', 'departemen'])
            ->filter(fn (User $u) => KenalKaryawan::kenal($nik, $u->nik))
            ->values();

        return response()->json([
            'status' => 'ok',
            'nik' => $target->nik,
            'nama' => $target->nama,
            'eligible' => $eligible,
        ]);
    }

    public function store(SimpanKenalKaryawanRequest $request): JsonResponse
    {
        $row = KenalKaryawan::tambah($request->validated()['nik_a'], $request->validated()['nik_b']);

        return response()->json(['pesan' => 'berhasil', 'id' => $row->id]);
    }

    public function destroy(KenalKaryawan $kenalKaryawan): JsonResponse
    {
        $kenalKaryawan->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
