<?php

namespace App\Http\Controllers;

use App\Exports\LaporanNilaiPakExport;
use App\Models\JustifikasiDibuka;
use App\Models\Setting;
use App\Models\User;
use App\Services\NilaiPakCalculator;
use App\Services\PenyesuaianPakService;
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
    public function __construct(
        private NilaiPakCalculator $calculator,
        private PenyesuaianPakService $penyesuaianService,
    ) {}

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
        $dibuka = JustifikasiDibuka::where('periode', $periode)->get(['jenis', 'nik_svp']);

        return response()->json([
            'pesan' => 'berhasil',
            'data' => $this->calculator->rekapSemuaKaryawan($periode, $departemen),
            'justifikasi_dibuka' => $dibuka->where('jenis', JustifikasiDibuka::JENIS_STAF)
                ->pluck('nik_svp')
                ->values()
                ->all(),
            'justifikasi_pimpinan_dibuka' => $dibuka->contains('jenis', JustifikasiDibuka::JENIS_PIMPINAN),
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
        $data = NilaiPakCalculator::tambahJustifikasi($this->calculator->rekapSemuaKaryawan($periode, $departemen));

        return Pdf::loadView('laporan.nilai-pak.pdf', compact('data', 'periode', 'departemen'))
            ->download("laporan-nilai-pak-{$periode}.pdf");
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);
        $data = NilaiPakCalculator::tambahJustifikasi($this->calculator->rekapSemuaKaryawan($periode, $departemen));

        return Excel::download(new LaporanNilaiPakExport($data), "laporan-nilai-pak-{$periode}.xlsx");
    }

    public function simpanPenyesuaian(Request $request): JsonResponse
    {
        $hasil = $this->penyesuaianService->simpan($request->all(), (string) $request->user()->nik);

        if (! $hasil['ok']) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => $hasil['error'],
                'errors' => $hasil['errors'],
            ], 422);
        }

        return response()->json(['pesan' => 'berhasil']);
    }

    public function bukaJustifikasi(Request $request): JsonResponse
    {
        $jenis = (string) $request->input('jenis', JustifikasiDibuka::JENIS_STAF);
        $validated = $request->validate([
            'jenis' => ['sometimes', 'in:'.JustifikasiDibuka::JENIS_STAF.','.JustifikasiDibuka::JENIS_PIMPINAN],
            'nik_svp' => $jenis === JustifikasiDibuka::JENIS_PIMPINAN
                ? ['nullable', 'string', 'max:20']
                : ['required', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
        ], [
            'jenis.in' => 'Jenis justifikasi tidak valid.',
            'nik_svp.required' => 'NIK SVP wajib diisi.',
            'periode.required' => 'Periode wajib diisi.',
            'periode.digits' => 'Periode harus 4 digit tahun.',
        ]);

        if ($jenis === JustifikasiDibuka::JENIS_PIMPINAN) {
            JustifikasiDibuka::firstOrCreate(
                [
                    'jenis' => JustifikasiDibuka::JENIS_PIMPINAN,
                    'nik_svp' => JustifikasiDibuka::NIK_PIMPINAN,
                    'periode' => (int) $validated['periode'],
                ],
                ['dibuka_oleh' => (string) $request->user()->nik]
            );

            return response()->json(['pesan' => 'berhasil', 'dibuka' => true]);
        }

        $svp = User::where('nik', $validated['nik_svp'])
            ->where('aktif', true)
            ->where('akses', '!=', 'admin')
            ->first(['nik', 'jabatan']);

        if (! $svp || ! NilaiPakCalculator::jabatanAdalahSvp($svp->jabatan)) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Karyawan yang dipilih bukan SVP aktif.',
            ], 422);
        }

        JustifikasiDibuka::firstOrCreate(
            [
                'jenis' => JustifikasiDibuka::JENIS_STAF,
                'nik_svp' => $svp->nik,
                'periode' => (int) $validated['periode'],
            ],
            ['dibuka_oleh' => (string) $request->user()->nik]
        );

        return response()->json(['pesan' => 'berhasil', 'dibuka' => true]);
    }

    public function tutupJustifikasi(Request $request): JsonResponse
    {
        $jenis = (string) $request->input('jenis', JustifikasiDibuka::JENIS_STAF);
        $validated = $request->validate([
            'jenis' => ['sometimes', 'in:'.JustifikasiDibuka::JENIS_STAF.','.JustifikasiDibuka::JENIS_PIMPINAN],
            'nik_svp' => $jenis === JustifikasiDibuka::JENIS_PIMPINAN
                ? ['nullable', 'string', 'max:20']
                : ['required', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
        ], [
            'jenis.in' => 'Jenis justifikasi tidak valid.',
            'nik_svp.required' => 'NIK SVP wajib diisi.',
            'periode.required' => 'Periode wajib diisi.',
            'periode.digits' => 'Periode harus 4 digit tahun.',
        ]);

        if ($jenis === JustifikasiDibuka::JENIS_PIMPINAN) {
            JustifikasiDibuka::where('jenis', JustifikasiDibuka::JENIS_PIMPINAN)
                ->where('nik_svp', JustifikasiDibuka::NIK_PIMPINAN)
                ->where('periode', (int) $validated['periode'])
                ->delete();

            return response()->json(['pesan' => 'berhasil', 'dibuka' => false]);
        }

        JustifikasiDibuka::where('jenis', JustifikasiDibuka::JENIS_STAF)
            ->where('nik_svp', $validated['nik_svp'])
            ->where('periode', (int) $validated['periode'])
            ->delete();

        return response()->json(['pesan' => 'berhasil', 'dibuka' => false]);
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
