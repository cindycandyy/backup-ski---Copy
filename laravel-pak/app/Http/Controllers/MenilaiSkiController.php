<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanMenilaiSkiRequest;
use App\Models\MenilaiSki;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Port dari menilai_ski.php, menilai_ski_add.php, penilai_ski.php, ubahPenilai_ski.php,
 * getOpsiPenilai_ski.php (bagian CRUD manual saja -- fitur "Generate Penilai" otomatis
 * sengaja ditunda ke irisan terpisah, lihat plan).
 *
 * CATATAN KETERBATASAN: penilai_ski.php lama memfilter calon penilai berdasarkan jabatan
 * struktural berjenjang (KABAG/MANAGER/DIREKTUR) dan direktorat yang sama. Skema `users` di
 * Laravel belum punya kolom jabatan terstruktur (cuma teks bebas), jadi getOpsiPenilai() di sini
 * hanya memfilter departemen yang sama -- penyederhanaan sementara, bukan port 1:1.
 */
class MenilaiSkiController extends Controller
{
    public function index(): View
    {
        return view('ski.menilai.index');
    }

    /** Port query menilai_ski.php -- list assignment + nama dari tabel users. */
    public function data(): JsonResponse
    {
        $data = MenilaiSki::orderByDesc('periode')->orderBy('id')->get()->map(function (MenilaiSki $m) {
            $dinilai = User::firstWhere('nik', $m->nikmenilai);

            return [
                'id' => $m->id,
                'periode' => $m->periode,
                'nikmenilai' => $m->nikmenilai,
                'nama' => $dinilai->nama ?? '-',
                'departemen' => $dinilai->departemen ?? '-',
                'penilai' => $m->penilai,
                'approver' => $m->approver,
            ];
        });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    /**
     * Port getOpsiPenilai_ski.php -- calon penilai untuk 1 NIK yang akan dinilai.
     * Penyederhanaan: semua user aktif di departemen yang sama, kecuali NIK itu sendiri.
     */
    public function getOpsiPenilai(Request $request): JsonResponse
    {
        $nik = $request->query('nik');
        $pegawai = User::firstWhere('nik', $nik);

        if (! $pegawai) {
            return response()->json(['status' => 'error', 'msg' => 'Pegawai tidak ditemukan']);
        }

        $opsi = User::where('nik', '!=', $nik)
            ->where('iddep', $pegawai->iddep)
            ->where('aktif', true)
            ->orderBy('nik')
            ->get(['nik', 'nama'])
            ->map(fn (User $u) => ['nik' => $u->nik, 'nama' => $u->nama]);

        return response()->json(['status' => 'ok', 'nama' => $pegawai->nama, 'data' => $opsi]);
    }

    public function store(SimpanMenilaiSkiRequest $request): JsonResponse
    {
        $menilai = MenilaiSki::create($request->validated());

        return response()->json(['pesan' => 'berhasil', 'id' => $menilai->id]);
    }

    /** Port ubahPenilai_ski.php. */
    public function update(SimpanMenilaiSkiRequest $request, MenilaiSki $menilai): JsonResponse
    {
        $menilai->update($request->validated());

        return response()->json(['pesan' => 'berhasil', 'id' => $menilai->id]);
    }

    /** Port hap.php untuk tabel menilai_ski. */
    public function destroy(Request $request, MenilaiSki $menilai): JsonResponse
    {
        if (! $request->user()->hasRole('admin')) {
            abort(403, 'Hanya admin yang dapat menghapus assignment penilai.');
        }

        $menilai->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
