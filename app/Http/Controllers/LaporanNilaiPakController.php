<?php

namespace App\Http\Controllers;

use App\Exports\LaporanNilaiPakExport;
use App\Models\Setting;
use App\Models\User;
use App\Services\NilaiPakCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Laporan Penilaian Gabungan (PAK) -- gabungan KPI Individu + Soft Comp + Hard Comp,
 * port formula hasilPAK.php. Lihat NilaiPakCalculator utk detail formula & normalisasi
 * skala. Admin-only, dipakai jadi laporan akhir kinerja tiap karyawan per periode.
 */
class LaporanNilaiPakController extends Controller
{
    public function __construct(private NilaiPakCalculator $calculator) {}

    public function index(): View
    {
        return view('laporan.nilai-pak.index', [
            'periodeAktif' => (int) Setting::get('periode_aktif', (string) now()->year),
            'opsiDepartemen' => $this->opsiDepartemen(),
        ]);
    }

    public function rekap(Request $request): JsonResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);

        return response()->json([
            'pesan' => 'berhasil',
            'data' => $this->calculator->rekapSemuaKaryawan($periode, $departemen),
        ]);
    }

    public function detail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
        ]);

        $pegawai = User::firstWhere('nik', $validated['nik']);
        $hasil = $this->calculator->hitungSatuKaryawan($validated['nik'], (int) $validated['periode']);

        return response()->json([
            'pesan' => 'berhasil',
            'pegawai' => [
                'nik' => $validated['nik'],
                'nama' => $pegawai->nama ?? '-',
                'jabatan' => $pegawai->jabatan ?? '-',
                'departemen' => $pegawai->departemen ?? '-',
            ],
            ...$hasil,
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        [$periode, $departemen] = $this->ambilFilter($request);
        $data = $this->calculator->rekapSemuaKaryawan($periode, $departemen);

        return Pdf::loadView('laporan.nilai-pak.pdf', compact('data', 'periode', 'departemen'))
            ->download("laporan-nilai-pak-{$periode}.pdf");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);
        $data = $this->calculator->rekapSemuaKaryawan($periode, $departemen);

        return Excel::download(new LaporanNilaiPakExport($data), "laporan-nilai-pak-{$periode}.xlsx");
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
