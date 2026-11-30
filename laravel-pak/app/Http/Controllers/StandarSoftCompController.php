<?php

namespace App\Http\Controllers;

use App\Exports\StandarSoftCompExport;
use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\SoalSoftComp;
use App\Models\StandarSoftComp;
use App\Models\TipeSoftComp;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Standar KKJ -- port standard_kkj.php, standard_kkj_add.php, ubahStdKKJ.php.
 *
 * Menyimpan nilai standar (1-5) yang diharapkan untuk tiap kombinasi soal x jabatan.
 * Seperti sistem lama, standar berlaku global (tidak per periode).
 */
class StandarSoftCompController extends Controller
{
    public function index(): View
    {
        return view('soft-comp.standar.index', [
            'departemenList' => Departemen::orderBy('nama')->get(),
            'tipeList' => TipeSoftComp::orderBy('urutan')->orderBy('id')->get(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return response()->json([
            'pesan' => 'berhasil',
            'data' => $this->rows($request->query('departemen_id')),
        ]);
    }

    private const MAKS_BARIS_PDF = 1300;

    public function exportPdf(Request $request): Response
    {
        $data = $this->rows($request->query('departemen_id'));
        $departemen = $this->namaDepartemen($request->query('departemen_id'));

        // ponytail: dompdf kehabisan memori pada ribuan baris (3.500 baris > 1GB). Batas ini
        // cukup utk departemen terbesar; semua departemen sekaligus lewat Export Excel.
        if (count($data) > self::MAKS_BARIS_PDF) {
            // teks biasa: halaman error bawaan tidak menampilkan pesannya saat debug mati
            return response('Data terlalu banyak untuk PDF. Pilih satu departemen dulu, atau pakai Export Excel.', 422, ['Content-Type' => 'text/plain; charset=utf-8']);
        }
        ini_set('memory_limit', '512M');
        set_time_limit(180);

        return Pdf::loadView('soft-comp.standar.pdf', compact('data', 'departemen'))
            ->download('standar-kkj.pdf');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        return Excel::download(
            new StandarSoftCompExport($this->rows($request->query('departemen_id'))),
            'standar-kkj.xlsx'
        );
    }

    private function namaDepartemen(?string $departemenId): ?string
    {
        return $departemenId ? Departemen::find($departemenId)?->nama : null;
    }

    /**
     * Satu sumber kebenaran untuk tabel di layar maupun file export, supaya angka
     * yang ter-export tidak pernah berbeda dari yang dilihat pengguna.
     *
     * @return \Illuminate\Support\Collection<int, array{id:int,jabatan:string,departemen:string,kompetensi:string,tipe:string,std:int}>
     */
    private function rows(?string $departemenId): \Illuminate\Support\Collection
    {
        return StandarSoftComp::with(['soal.tipe', 'jabatan.departemen'])
            ->when($departemenId, fn ($q, $dep) => $q->whereHas('jabatan', fn ($j) => $j->where('departemen_id', $dep)))
            ->get()
            // Urut jabatan (senior dulu) lalu soal; keduanya di relasi, jadi diurutkan
            // di PHP setelah eager-load -- bukan orderBy SQL yang butuh join manual.
            ->sortBy(fn (StandarSoftComp $s) => sprintf(
                '%05d-%05d',
                $s->jabatan->urutan ?? 0,
                $s->soal->urutan ?? 0
            ))
            ->values()
            ->map(fn (StandarSoftComp $s) => [
                'id' => $s->id,
                'jabatan' => $s->jabatan->nama ?? '-',
                'departemen' => $s->jabatan->departemen->nama ?? '-',
                'kompetensi' => $s->soal->kompetensi ?? '-',
                'tipe' => $s->soal->tipe->nama ?? '-',
                'std' => $s->std,
            ]);
    }

    /**
     * Daftar jabatan + soal untuk modal tambah massal. Tiap jabatan membawa `usulan_std`
     * supaya kolom Std di form sudah terisi otomatis, dan tiap soal membawa `inti`
     * supaya soal Kompetensi Inti bisa tercentang otomatis (ikut sistem lama).
     */
    public function opsi(Request $request): JsonResponse
    {
        $departemenId = $request->query('departemen_id');

        $jabatan = Jabatan::query()
            ->when($departemenId, fn ($q, $dep) => $q->where('departemen_id', $dep))
            ->orderBy('urutan')->orderBy('nama')->get()
            ->map(fn (Jabatan $j) => [
                'id' => $j->id,
                'nama' => $j->nama,
                'urutan' => $j->urutan,
                'usulan_std' => StandarSoftComp::usulanStd($j->urutan),
            ]);

        $soal = SoalSoftComp::with('tipe')->orderBy('urutan')->orderBy('id')->get()
            ->map(fn (SoalSoftComp $s) => [
                'id' => $s->id,
                'kompetensi' => $s->kompetensi,
                'tipe' => $s->tipe->nama ?? '-',
                'inti' => $s->tipe?->isInti() ?? false,
            ]);

        return response()->json(['pesan' => 'berhasil', 'jabatan' => $jabatan, 'soal' => $soal]);
    }

    /**
     * Simpan massal: kombinasi (jabatan terpilih x soal terpilih). Baris yang sudah ada
     * DILEWATI, bukan ditimpa -- meniru dedupe guard di standard_kkj_add.php:43, supaya
     * std yang sudah disesuaikan manual oleh SDM tidak tertimpa usulan otomatis.
     *
     * Dedupe-check + insert dilakukan sekaligus (bukan loop create() per pasangan) supaya
     * bulk-add ratusan jabatan x puluhan soal tidak timeout -- lihat TODO-CODING-LARAVEL.md
     * Irisan D, request awal 3.549 baris via loop create() kena timeout 30 detik.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jabatan_id' => ['required', 'array', 'min:1'],
            'jabatan_id.*' => ['integer', 'exists:jabatan,id'],
            'soal_id' => ['required', 'array', 'min:1'],
            'soal_id.*' => ['integer', 'exists:soal_soft_comp,id'],
        ], [
            'jabatan_id.required' => 'Pilih minimal satu jabatan.',
            'soal_id.required' => 'Pilih minimal satu soal.',
        ]);

        $jabatanList = Jabatan::whereIn('id', $validated['jabatan_id'])->get(['id', 'urutan']);
        $soalIdList = $validated['soal_id'];

        $sudahAda = StandarSoftComp::whereIn('jabatan_id', $jabatanList->pluck('id'))
            ->whereIn('soal_soft_comp_id', $soalIdList)
            ->get(['jabatan_id', 'soal_soft_comp_id'])
            ->map(fn (StandarSoftComp $s) => $s->jabatan_id.'-'.$s->soal_soft_comp_id)
            ->flip();

        $sekarang = now();
        $baris = [];

        foreach ($jabatanList as $jabatan) {
            foreach ($soalIdList as $soalId) {
                if (isset($sudahAda[$jabatan->id.'-'.$soalId])) {
                    continue;
                }

                $baris[] = [
                    'soal_soft_comp_id' => $soalId,
                    'jabatan_id' => $jabatan->id,
                    'std' => StandarSoftComp::usulanStd($jabatan->urutan),
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ];
            }
        }

        foreach (array_chunk($baris, 500) as $chunk) {
            StandarSoftComp::insert($chunk);
        }

        return response()->json([
            'pesan' => 'berhasil',
            'ditambah' => count($baris),
            'dilewati' => $sudahAda->count(),
        ]);
    }

    /** Hanya `std` yang bisa diubah -- pasangan soal x jabatan-nya tetap. */
    public function update(Request $request, StandarSoftComp $standar): JsonResponse
    {
        $validated = $request->validate([
            'std' => ['required', 'integer', 'min:0', 'max:'.StandarSoftComp::STD_MAKS],
        ], [
            'std.required' => 'Nilai standar wajib diisi.',
            'std.min' => 'Nilai standar minimal 0 (0 = tidak berlaku).',
            'std.max' => 'Nilai standar maksimal '.StandarSoftComp::STD_MAKS.'.',
        ]);

        $standar->update($validated);

        return response()->json(['pesan' => 'berhasil', 'id' => $standar->id]);
    }

    public function destroy(StandarSoftComp $standar): JsonResponse
    {
        $standar->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
