<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSoalSoftCompRequest;
use App\Models\JawabanSoftComp;
use App\Models\PenilaianDetailSoftComp;
use App\Models\SoalSoftComp;
use App\Models\TipeSoftComp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manage Soal & Jawaban Soft Competency (KKJ) -- port master_soal.php, soal_tipe.php,
 * soal_kuis.php, soal_jawaban.php, editSoalKKJ.php/ubahSoalKKJ.php dari sistem lama.
 *
 * Di sistem lama tabel Kategori dan tabel Soal ditumpuk di satu halaman; di sini
 * digabung jadi 1 halaman 2 tab (pola yang sama dgn Data Pegawai & Jabatan).
 */
class SoalSoftCompController extends Controller
{
    public function index(): View
    {
        return view('soft-comp.master-soal.index', [
            'tipeList' => TipeSoftComp::orderBy('urutan')->orderBy('id')->get(),
        ]);
    }

    /* ---------------- Kategori ---------------- */

    public function dataTipe(): JsonResponse
    {
        $data = TipeSoftComp::withCount('soal')
            ->orderBy('urutan')->orderBy('id')->get()
            ->map(fn (TipeSoftComp $t) => [
                'id' => $t->id,
                'nama' => $t->nama,
                'urutan' => $t->urutan,
                'jumlah_soal' => $t->soal_count,
            ]);

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function storeTipe(Request $request): JsonResponse
    {
        $validated = $this->validasiTipe($request);

        $tipe = TipeSoftComp::create($validated);

        return response()->json(['pesan' => 'berhasil', 'id' => $tipe->id]);
    }

    public function updateTipe(Request $request, TipeSoftComp $tipe): JsonResponse
    {
        $validated = $this->validasiTipe($request, $tipe);

        $tipe->update($validated);

        return response()->json(['pesan' => 'berhasil', 'id' => $tipe->id]);
    }

    public function destroyTipe(TipeSoftComp $tipe): JsonResponse
    {
        // Soal menunjuk ke kategori lewat FK; menghapus kategori yang masih dipakai akan
        // membuat soal-soal itu kehilangan induknya. Ditolak dgn pesan jelas, sama seperti
        // guard "Jabatan masih dipakai pegawai" di JabatanController.
        if ($tipe->soal()->exists()) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Kategori ini masih dipakai oleh soal, tidak dapat dihapus.',
            ], 422);
        }

        $tipe->delete();

        return response()->json(['pesan' => 'berhasil']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiTipe(Request $request, ?TipeSoftComp $tipe = null): array
    {
        return $request->validate([
            'nama' => [
                'required', 'string', 'max:255',
                'unique:tipe_soft_comp,nama'.($tipe ? ','.$tipe->id : ''),
            ],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique' => 'Nama kategori ini sudah ada.',
        ]);
    }

    /* ---------------- Soal ---------------- */

    public function dataSoal(): JsonResponse
    {
        $data = SoalSoftComp::with('tipe')->withCount('jawaban')
            ->orderBy('urutan')->orderBy('id')->get()
            ->map(fn (SoalSoftComp $s) => [
                'id' => $s->id,
                'kompetensi' => $s->kompetensi,
                'deskripsi' => $s->deskripsi,
                'tipe_soft_comp_id' => $s->tipe_soft_comp_id,
                'tipe' => $s->tipe->nama ?? '-',
                'urutan' => $s->urutan,
                'jumlah_jawaban' => $s->jawaban_count,
            ]);

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function store(SimpanSoalSoftCompRequest $request): JsonResponse
    {
        $soal = SoalSoftComp::create($request->validated());

        return response()->json(['pesan' => 'berhasil', 'id' => $soal->id]);
    }

    public function update(SimpanSoalSoftCompRequest $request, SoalSoftComp $soal): JsonResponse
    {
        $soal->update($request->validated());

        return response()->json(['pesan' => 'berhasil', 'id' => $soal->id]);
    }

    public function destroy(SoalSoftComp $soal): JsonResponse
    {
        // jawaban_soft_comp & standar_soft_comp ikut terhapus lewat cascadeOnDelete, tapi
        // penilaian_detail_soft_comp & hasil_penilaian_soft_comp TIDAK cascade (snapshot data
        // penilaian yang sudah berjalan) -- soal yang sudah dipakai penilaian ditolak dulu,
        // supaya tidak jatuh ke QueryException FK mentah. Pola sama dgn destroyTipe() di atas.
        if (PenilaianDetailSoftComp::where('soal_soft_comp_id', $soal->id)->exists()) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Soal ini sudah dipakai dalam penilaian, tidak dapat dihapus.',
            ], 422);
        }

        $soal->delete();

        return response()->json(['pesan' => 'berhasil']);
    }

    /* ---------------- Jawaban (6 opsi skala sekaligus) ---------------- */

    public function dataJawaban(SoalSoftComp $soal): JsonResponse
    {
        $soal->load('jawaban');

        return response()->json([
            'pesan' => 'berhasil',
            'soal' => [
                'id' => $soal->id,
                'kompetensi' => $soal->kompetensi,
                'deskripsi' => $soal->deskripsi,
            ],
            'jawaban' => $soal->jawaban->mapWithKeys(fn (JawabanSoftComp $j) => [$j->bobot => $j->jawaban]),
        ]);
    }

    /**
     * Generate/replace 6 opsi skala 0-5 sekaligus (dikonfirmasi dari data produksi asli:
     * seluruh 21 soal KKJ punya tepat 6 opsi jawaban bobot 0-5). nourut = 6 - bobot
     * (mapping {0..5}->{6..1}, nourut=1 tetap jawaban terbaik/bobot tertinggi -- pola
     * sama arahnya dgn MasterSoalSkiController::simpanJawabanSkala, cuma skalanya beda).
     */
    public function simpanJawabanSkala(Request $request, SoalSoftComp $soal): JsonResponse
    {
        $validated = $request->validate([
            'jawab.0' => ['required', 'string'],
            'jawab.1' => ['required', 'string'],
            'jawab.2' => ['required', 'string'],
            'jawab.3' => ['required', 'string'],
            'jawab.4' => ['required', 'string'],
            'jawab.5' => ['required', 'string'],
        ], [
            'jawab.*.required' => 'Semua 6 pilihan jawaban wajib diisi.',
        ]);

        foreach ($validated['jawab'] as $bobot => $teks) {
            JawabanSoftComp::updateOrCreate(
                ['soal_soft_comp_id' => $soal->id, 'bobot' => $bobot],
                ['jawaban' => $teks, 'nourut' => 6 - $bobot]
            );
        }

        return response()->json(['pesan' => 'berhasil']);
    }
}
