<?php

namespace App\Http\Controllers;

use App\Exports\HasilPenilaianSoftCompExport;
use App\Models\HasilPenilaianSoftComp;
use App\Models\User;
use App\Services\SoftKkjScoreCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Port dari hasilNilai.php, hasilNilaiDownload.php, hasilNilaidownloadExport.php,
 * detailNilai.php (Soft Comp/KKJ). Route role:admin -- laporan rekap lintas-pegawai.
 *
 * Beda dari HasilPenilaianSkiController: tidak ada breakdown per kuartal (KKJ legacy
 * hanya berperiode tahun), rekap langsung nilai akhir 1 baris per pegawai.
 */
class HasilPenilaianSoftCompController extends Controller
{
    public function __construct(private readonly SoftKkjScoreCalculator $calculator) {}

    public function index(): View
    {
        return view('soft-comp.hasil.index', [
            'opsiDepartemen' => $this->opsiDepartemen(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function opsiDepartemen(): array
    {
        return User::query()
            ->whereNotNull('departemen')
            ->distinct()
            ->orderBy('departemen')
            ->pluck('departemen')
            ->all();
    }

    public function rekap(Request $request): JsonResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);

        return response()->json(['pesan' => 'berhasil', 'data' => $this->rows($periode, $departemen)]);
    }

    public function detailSoal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
        ]);

        $items = HasilPenilaianSoftComp::with('soal.tipe')
            ->where('nik', $validated['nik'])
            ->where('periode', $validated['periode'])
            ->get()
            ->map(fn (HasilPenilaianSoftComp $h) => [
                'tipe' => $h->soal->tipe->nama ?? '-',
                'kompetensi' => $h->soal->kompetensi ?? '-',
                'std' => $h->std,
                'rerata_soal' => $h->rerata_soal,
                'kkj_soal' => $h->kkj_soal,
            ]);

        return response()->json(['pesan' => 'berhasil', 'items' => $items]);
    }

    public function exportPdf(Request $request): Response
    {
        [$periode, $departemen] = $this->ambilFilter($request);
        $data = $this->rows($periode, $departemen);

        return Pdf::loadView('soft-comp.hasil.pdf', compact('data', 'periode', 'departemen'))
            ->download("hasil-soft-comp-{$periode}.pdf");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);

        return Excel::download(
            new HasilPenilaianSoftCompExport($this->rows($periode, $departemen)),
            "hasil-soft-comp-{$periode}.xlsx"
        );
    }

    /**
     * @return array{0: int, 1: ?string}
     */
    private function ambilFilter(Request $request): array
    {
        $periode = (int) $request->query('periode', now()->year);
        $departemen = $request->query('departemen');
        $departemen = ($departemen === 'semua' || $departemen === '' || $departemen === null) ? null : $departemen;

        return [$periode, $departemen];
    }

    /**
     * Satu sumber kebenaran utk tabel di layar maupun file export. Hanya menyertakan
     * pegawai yang sudah punya hasil teragregasi (HasilPenilaianSoftComp) utk periode
     * ini -- pegawai yang belum selesai dinilai tidak tampil, bukan tampil dgn nilai 0.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function rows(int $periode, ?string $departemen): \Illuminate\Support\Collection
    {
        $nikDenganHasil = HasilPenilaianSoftComp::where('periode', $periode)
            ->distinct()
            ->pluck('nik');

        $nilaiByNik = $this->calculator->nilaiAkhirBatch($nikDenganHasil, $periode);

        return User::query()
            ->whereIn('nik', $nikDenganHasil)
            ->when($departemen, fn ($q, $dep) => $q->where('departemen', $dep))
            ->orderBy('nama')
            ->get()
            ->map(function (User $u) use ($nilaiByNik) {
                $nilai = $nilaiByNik[$u->nik] ?? null;

                return [
                    'nik' => $u->nik,
                    'nama' => $u->nama,
                    'jabatan' => $u->jabatanRef->nama ?? $u->jabatan ?? '-',
                    'departemen' => $u->departemenRef->nama ?? $u->departemen ?? '-',
                    'rata_total' => $nilai['rata_total'] ?? 0.0,
                    'nilai_kkj' => $nilai['nilai_kkj'] ?? 0.0,
                    'pak_20' => $nilai['pak_20'] ?? 0.0,
                    'grade' => $nilai['grade'] ?? '-',
                ];
            });
    }
}
