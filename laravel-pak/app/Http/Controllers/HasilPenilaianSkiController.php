<?php

namespace App\Http\Controllers;

use App\Exports\HasilPenilaianSkiExport;
use App\Models\User;
use App\Services\HasilPenilaianSkiQuery;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Port dari hasilNilai_ski.php, hasilNilaiDownload_ski.php, detailNilai_ski.php,
 * hasilNilaiSKIdownloadExport.php (Irisan 6/7: export PDF/Excel asli menggantikan
 * trik lama yang cuma kirim HTML dengan Content-Type palsu).
 * Route role:admin -- ini laporan rekap lintas-pegawai untuk SDM, bukan modul karyawan biasa.
 */
class HasilPenilaianSkiController extends Controller
{
    public function __construct(private HasilPenilaianSkiQuery $query) {}

    public function index(): View
    {
        return view('ski.hasil.index', [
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

    /** Port hasilNilaiDownload_ski.php -- rekap Q1-Q4 + rata2 per pegawai. */
    public function rekap(Request $request): JsonResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);

        $data = $this->query->rekapPerPegawai($periode, $departemen);

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    /** Irisan 6 -- export PDF asli (barryvdh/laravel-dompdf), pengganti raport HTML lama. */
    public function exportPdf(Request $request): Response
    {
        [$periode, $departemen] = $this->ambilFilter($request);
        $data = $this->query->rekapPerPegawai($periode, $departemen);

        $pdf = Pdf::loadView('ski.hasil.pdf', compact('data', 'periode', 'departemen'));

        return $pdf->download("hasil-ski-{$periode}.pdf");
    }

    /** Irisan 7 -- export Excel asli (maatwebsite/excel), pengganti trik Content-Type palsu di hasilNilaiSKIdownloadExport.php. */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);
        $data = $this->query->rekapPerPegawai($periode, $departemen);

        return Excel::download(new HasilPenilaianSkiExport($data), "hasil-ski-{$periode}.xlsx");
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

    /** Port detailNilai_ski.php act=pak -- rata2 per kuartal utk 1 pegawai. */
    public function detailKuartal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
        ]);

        $hasil = $this->query->rataRataPerKuartal($validated['nik'], (int) $validated['periode']);

        return response()->json(['pesan' => 'berhasil'] + $hasil);
    }

    /** Port detailNilai_ski.php (rincian per soal) -- 1 pegawai+periode+kuartal. */
    public function detailSoal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
            'quarter' => ['required', 'in:Q1,Q2,Q3,Q4'],
        ]);

        $hasil = $this->query->detailPerSoal($validated['nik'], (int) $validated['periode'], $validated['quarter']);

        return response()->json(['pesan' => 'berhasil'] + $hasil);
    }
}
