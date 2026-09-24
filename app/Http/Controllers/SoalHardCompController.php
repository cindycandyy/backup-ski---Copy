<?php

namespace App\Http\Controllers;

use App\Models\JawabanHardComp;
use App\Models\SoalHardComp;
use App\Models\TipeHardComp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Manage Soal & Jawaban Hard Competency -- port soal_kuis_hard.php + tipe_hard dari
 * sistem lama. Sama seperti Soft Competency, kategori dan soal digabung jadi 1 halaman 2 tab.
 *
 * BEDA dengan Soft Competency: jumlah pilihan jawaban tidak dipatok 4, dan tiap pilihan
 * punya `nilai` sendiri (poin kalau dipilih) -- jadi jawaban disimpan sebagai daftar
 * dinamis, bukan 4 kolom skala tetap.
 */
class SoalHardCompController extends Controller
{
    public function index(): View
    {
        return view('hard-comp.master-soal.index', [
            'tipeList' => TipeHardComp::orderBy('urutan')->orderBy('id')->get(),
        ]);
    }

    /* ---------------- Kategori / set soal ---------------- */

    public function dataTipe(): JsonResponse
    {
        $data = TipeHardComp::withCount('soal')
            ->orderBy('urutan')->orderBy('id')->get()
            ->map(fn (TipeHardComp $t) => [
                'id' => $t->id,
                'nama' => $t->nama,
                'urutan' => $t->urutan,
                'jumlah_soal' => $t->soal_count,
            ]);

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function storeTipe(Request $request): JsonResponse
    {
        $tipe = TipeHardComp::create($this->validasiTipe($request));

        return response()->json(['pesan' => 'berhasil', 'id' => $tipe->id]);
    }

    public function updateTipe(Request $request, TipeHardComp $tipe): JsonResponse
    {
        $tipe->update($this->validasiTipe($request, $tipe));

        return response()->json(['pesan' => 'berhasil', 'id' => $tipe->id]);
    }

    public function destroyTipe(TipeHardComp $tipe): JsonResponse
    {
        if ($tipe->soal()->exists()) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Set soal ini masih berisi soal, tidak dapat dihapus.',
            ], 422);
        }

        // Sesi ujian menunjuk ke tipe; menghapusnya akan membuat riwayat nilai kehilangan induk.
        if ($tipe->sesi()->exists()) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Set soal ini sudah pernah dikerjakan pegawai, tidak dapat dihapus.',
            ], 422);
        }

        $tipe->delete();

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Preview seluruh soal + pilihan jawaban dalam satu set, dipakai admin sblm soal dikerjakan pegawai. */
    public function previewTipe(TipeHardComp $tipe): JsonResponse
    {
        $soalList = $tipe->soal()->with('jawaban')->get();

        return response()->json([
            'pesan' => 'berhasil',
            'tipe' => ['id' => $tipe->id, 'nama' => $tipe->nama],
            'soal' => $soalList->map(fn (SoalHardComp $s) => [
                'no_soal' => $s->no_soal,
                'soal' => $s->soal,
                'aktif' => $s->aktif,
                'jawaban' => $s->jawaban->map(fn (JawabanHardComp $j) => [
                    'jawaban' => $j->jawaban,
                    'benar' => $j->nilai > 0,
                ])->values(),
            ])->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiTipe(Request $request, ?TipeHardComp $tipe = null): array
    {
        return $request->validate([
            'nama' => [
                'required', 'string', 'max:255',
                'unique:tipe_hard_comp,nama'.($tipe ? ','.$tipe->id : ''),
            ],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ], [
            'nama.required' => 'Nama set soal wajib diisi.',
            'nama.unique' => 'Nama set soal ini sudah ada.',
        ]);
    }

    /* ---------------- Soal ---------------- */

    public function dataSoal(): JsonResponse
    {
        $data = SoalHardComp::with('tipe')->withCount('jawaban')
            ->orderBy('tipe_hard_comp_id')->orderBy('no_soal')->get()
            ->map(fn (SoalHardComp $s) => [
                'id' => $s->id,
                'no_soal' => $s->no_soal,
                'soal' => $s->soal,
                'tipe_hard_comp_id' => $s->tipe_hard_comp_id,
                'tipe' => $s->tipe->nama ?? '-',
                'aktif' => $s->aktif,
                'jumlah_jawaban' => $s->jawaban_count,
            ]);

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    /**
     * Soal + seluruh pilihan jawabannya disimpan sekaligus dalam satu request,
     * mengikuti pola modal Edit gabungan yang dipakai modul lain.
     */
    public function simpan(Request $request, ?SoalHardComp $soal = null): JsonResponse
    {
        $validated = $this->validasiSoal($request);

        DB::transaction(function () use ($validated, &$soal) {
            $atribut = [
                'tipe_hard_comp_id' => $validated['tipe_hard_comp_id'],
                'no_soal' => $validated['no_soal'],
                'soal' => $validated['soal'],
                'aktif' => $validated['aktif'] ?? true,
            ];

            $soal = $soal?->exists
                ? tap($soal)->update($atribut)
                : SoalHardComp::create($atribut);

            $this->simpanJawaban($soal, $validated['jawaban']);
        });

        return response()->json(['pesan' => 'berhasil', 'id' => $soal->id]);
    }

    public function destroy(SoalHardComp $soal): JsonResponse
    {
        // Soal yang jawabannya sudah dipakai di sesi ujian tidak boleh hilang, karena
        // jawaban_sesi_hard menunjuk ke soal ini (riwayat nilai jadi tidak bisa dibaca).
        // Nonaktifkan saja lewat kolom `aktif`.
        if (DB::table('jawaban_sesi_hard')->where('soal_hard_comp_id', $soal->id)->exists()) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Soal ini sudah pernah dijawab pegawai, tidak dapat dihapus. Nonaktifkan saja lewat tombol Edit.',
            ], 422);
        }

        // jawaban_hard_comp ikut terhapus lewat cascadeOnDelete.
        $soal->delete();

        return response()->json(['pesan' => 'berhasil']);
    }

    public function dataJawaban(SoalHardComp $soal): JsonResponse
    {
        $soal->load('jawaban');

        return response()->json([
            'pesan' => 'berhasil',
            'soal' => [
                'id' => $soal->id,
                'no_soal' => $soal->no_soal,
                'soal' => $soal->soal,
                'tipe_hard_comp_id' => $soal->tipe_hard_comp_id,
                'aktif' => $soal->aktif,
            ],
            'jawaban' => $soal->jawaban->map(fn (JawabanHardComp $j) => [
                'jawaban' => $j->jawaban,
                'nilai' => $j->nilai,
            ])->values(),
        ]);
    }

    /**
     * Tulis ulang seluruh pilihan jawaban soal ini. Baris lama yang tidak terpakai
     * dihapus supaya jumlah opsi tidak menggandakan setiap kali soal diedit.
     *
     * @param  array<int, array{jawaban: string, nilai: int|null}>  $daftar
     */
    private function simpanJawaban(SoalHardComp $soal, array $daftar): void
    {
        foreach (array_values($daftar) as $i => $baris) {
            JawabanHardComp::updateOrCreate(
                ['soal_hard_comp_id' => $soal->id, 'nourut' => $i + 1],
                ['jawaban' => $baris['jawaban'], 'nilai' => (int) ($baris['nilai'] ?? 0)]
            );
        }

        $soal->jawaban()->where('nourut', '>', count($daftar))->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiSoal(Request $request): array
    {
        return $request->validate([
            'tipe_hard_comp_id' => ['required', 'exists:tipe_hard_comp,id'],
            'no_soal' => ['required', 'integer', 'min:1'],
            'soal' => ['required', 'string'],
            'aktif' => ['nullable', 'boolean'],
            'jawaban' => ['required', 'array', 'min:2'],
            'jawaban.*.jawaban' => ['required', 'string'],
            'jawaban.*.nilai' => ['nullable', 'integer', 'min:0', 'max:255'],
        ], [
            'tipe_hard_comp_id.required' => 'Set soal wajib dipilih.',
            'no_soal.required' => 'Nomor soal wajib diisi.',
            'soal.required' => 'Pertanyaan wajib diisi.',
            'jawaban.required' => 'Pilihan jawaban wajib diisi.',
            'jawaban.min' => 'Minimal 2 pilihan jawaban.',
            'jawaban.*.jawaban.required' => 'Teks pilihan jawaban tidak boleh kosong.',
        ]);
    }
}
