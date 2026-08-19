<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSoalSkiRequest;
use App\Models\JawabanSki;
use App\Models\PenilaianDetailSki;
use App\Models\SoalSki;
use App\Models\TipeSki;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Port dari master_soal_ski.php, soal_kuis_ski.php, ubahSoalSki.php, hapusSoalSki.php,
 * dan bagian jawaban_ski dari jawab_ski_user.php (act=add_ok/edit_ok/hp_ok).
 * Aksi admin (menu "Manage Soal & Jawaban" di sistem lama), guard via role:admin di route + FormRequest::authorize().
 */
class MasterSoalSkiController extends Controller
{
    public function index(): View
    {
        return view('ski.master-soal.index', [
            'tipeList' => TipeSki::orderBy('id')->get(),
        ]);
    }

    /** Port query gabungan master_soal_ski.php bagian "SOAL SKI". */
    public function data(): JsonResponse
    {
        $soal = SoalSki::with('tipeSki')
            ->withCount('jawaban')
            ->orderByDesc('periode')
            ->orderBy('id')
            ->get()
            ->map(fn (SoalSki $s) => [
                'id' => $s->id,
                'periode' => $s->periode,
                'soal' => $s->soal,
                'tipe_ski_id' => $s->tipe_ski_id,
                'tipe' => $s->tipeSki->tipe,
                'iddep' => $s->iddep,
                'nik' => $s->nik,
                'jumlah_jawaban' => $s->jawaban_count,
            ]);

        return response()->json(['pesan' => 'berhasil', 'data' => $soal]);
    }

    public function store(SimpanSoalSkiRequest $request): JsonResponse
    {
        $soal = SoalSki::create($request->validated());

        return response()->json(['pesan' => 'berhasil', 'id' => $soal->id]);
    }

    public function update(SimpanSoalSkiRequest $request, SoalSki $soal): JsonResponse
    {
        $soal->update($request->validated());

        return response()->json(['pesan' => 'berhasil', 'id' => $soal->id]);
    }

    public function destroy(Request $request, SoalSki $soal): JsonResponse
    {
        if (! $request->user()->hasRole('admin')) {
            abort(403, 'Hanya admin yang dapat menghapus soal.');
        }

        // penilaian_detail_ski tidak cascade dari soal_ski (snapshot data penilaian yang
        // sudah berjalan) -- soal yang sudah dipakai penilaian ditolak dulu, supaya tidak
        // jatuh ke QueryException FK mentah.
        if (PenilaianDetailSki::where('soal_ski_id', $soal->id)->exists()) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Soal ini sudah dipakai dalam penilaian, tidak dapat dihapus.',
            ], 422);
        }

        $soal->delete();

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Detail 1 soal + daftar jawaban (port detailTargetSKI.php). */
    public function show(Request $request, SoalSki $soal): JsonResponse
    {
        $soal->load(['tipeSki', 'jawaban']);

        return response()->json(['pesan' => 'berhasil', 'soal' => $soal]);
    }

    /**
     * Port jawab_ski_user.php act=simpanJawaban -- generate/replace 4 opsi jawaban skala 1-4 sekaligus.
     * nourut = 5-bobot (pola asli).
     */
    public function simpanJawabanSkala(Request $request, SoalSki $soal): JsonResponse
    {
        if (! $request->user()->hasRole('admin')) {
            abort(403, 'Hanya admin yang dapat mengubah pilihan jawaban soal.');
        }

        $validated = $request->validate([
            'jawab.1' => ['required', 'string'],
            'jawab.2' => ['required', 'string'],
            'jawab.3' => ['required', 'string'],
            'jawab.4' => ['required', 'string'],
        ]);

        foreach ($validated['jawab'] as $bobot => $teks) {
            JawabanSki::updateOrCreate(
                ['soal_ski_id' => $soal->id, 'bobot' => $bobot],
                ['jawaban' => $teks, 'nourut' => 5 - $bobot]
            );
        }

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Port jawab_ski_user.php act=hp_ok. */
    public function hapusJawaban(Request $request, JawabanSki $jawaban): JsonResponse
    {
        if (! $request->user()->hasRole('admin')) {
            abort(403, 'Hanya admin yang dapat menghapus pilihan jawaban.');
        }

        $jawaban->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
