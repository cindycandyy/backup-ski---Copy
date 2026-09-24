<?php

namespace App\Http\Controllers;

use App\Exports\HasilHardCompExport;
use App\Models\Setting;
use App\Models\User;
use App\Services\HasilHardCompQuery;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Hasil Penilaian Hard Competency + export -- port detailNilai_hard.php.
 * Pola export mengikuti HasilPenilaianSkiController (PDF dompdf + Excel asli).
 */
class HasilHardCompController extends Controller
{
    public function __construct(private HasilHardCompQuery $query) {}

    public function index(): View
    {
        return view('hard-comp.hasil.index', [
            'periodeAktif' => (int) Setting::get('periode_aktif', (string) now()->year),
            'opsiDepartemen' => $this->opsiDepartemen(),
        ]);
    }

    public function rekap(Request $request): JsonResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);

        return response()->json([
            'pesan' => 'berhasil',
            'data' => $this->query->rekapPerPegawai($periode, $departemen),
        ]);
    }

    /** Rincian nilai per set soal untuk 1 pegawai. */
    public function detail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
        ]);

        $hasil = $this->query->detailPerTipe($validated['nik'], (int) $validated['periode']);
        $pegawai = User::firstWhere('nik', $validated['nik']);

        return response()->json([
            'pesan' => 'berhasil',
            'pegawai' => [
                'nik' => $validated['nik'],
                'nama' => $pegawai->nama ?? '-',
                'jabatan' => $pegawai->jabatan ?? '-',
                'departemen' => $pegawai->departemen ?? '-',
            ],
        ] + $hasil);
    }

    public function exportPdf(Request $request): Response
    {
        [$periode, $departemen] = $this->ambilFilter($request);
        $data = $this->query->rekapPerPegawai($periode, $departemen);

        return Pdf::loadView('hard-comp.hasil.pdf', compact('data', 'periode', 'departemen'))
            ->download("hasil-hard-comp-{$periode}.pdf");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);
        $data = $this->query->rekapPerPegawai($periode, $departemen);

        return Excel::download(new HasilHardCompExport($data), "hasil-hard-comp-{$periode}.xlsx");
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
}
