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
        $dibuka = JustifikasiDibuka::with('penyelesai:nik,nama')
            ->where('periode', $periode)
            ->get(['jenis', 'nik_svp', 'selesai_at', 'selesai_oleh']);

        $barisStaf = $dibuka->where('jenis', JustifikasiDibuka::JENIS_STAF);
        $barisPimpinan = $dibuka->firstWhere('jenis', JustifikasiDibuka::JENIS_PIMPINAN);

        $selesaiStaf = [];
        foreach ($barisStaf as $row) {
            if ($row->sudahSelesai()) {
                $selesaiStaf[$row->nik_svp] = $row->infoSelesai();
            }
        }

        return response()->json([
            'pesan' => 'berhasil',
            'data' => $this->calculator->rekapSemuaKaryawan($periode, $departemen),
            'justifikasi_dibuka' => $barisStaf
                ->pluck('nik_svp')
                ->values()
                ->all(),
            'justifikasi_selesai' => (object) $selesaiStaf,
            'justifikasi_pimpinan_dibuka' => $barisPimpinan !== null,
            'justifikasi_pimpinan_selesai' => $barisPimpinan?->infoSelesai(),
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
        ini_set('memory_limit', '1024M'); // seluruh perusahaan = ratusan baris, dompdf boros memori
        set_time_limit(120);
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
        [$jenis, $validated] = $this->validasiPermintaanAksesJustifikasi($request);

        if ($jenis === JustifikasiDibuka::JENIS_PIMPINAN) {
            $baris = JustifikasiDibuka::firstOrCreate(
                [
                    'jenis' => JustifikasiDibuka::JENIS_PIMPINAN,
                    'nik_svp' => JustifikasiDibuka::NIK_PIMPINAN,
                    'periode' => (int) $validated['periode'],
                ],
                ['dibuka_oleh' => (string) $request->user()->nik]
            );

            return response()->json([
                'pesan' => 'berhasil',
                'dibuka' => true,
                'selesai' => $baris->sudahSelesai(),
                'selesai_info' => $baris->infoSelesai(),
            ]);
        }

        $svp = $this->cariSvpAktif($validated['nik_svp']);
        if (! $svp) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Karyawan yang dipilih bukan SVP aktif.',
            ], 422);
        }

        $baris = JustifikasiDibuka::firstOrCreate(
            [
                'jenis' => JustifikasiDibuka::JENIS_STAF,
                'nik_svp' => $svp->nik,
                'periode' => (int) $validated['periode'],
            ],
            ['dibuka_oleh' => (string) $request->user()->nik]
        );

        return response()->json([
            'pesan' => 'berhasil',
            'dibuka' => true,
            'selesai' => $baris->sudahSelesai(),
            'selesai_info' => $baris->infoSelesai(),
        ]);
    }

    public function bukaKembaliJustifikasi(Request $request): JsonResponse
    {
        [$jenis, $validated] = $this->validasiPermintaanAksesJustifikasi($request);

        if ($jenis === JustifikasiDibuka::JENIS_PIMPINAN) {
            $baris = JustifikasiDibuka::firstOrNew([
                'jenis' => JustifikasiDibuka::JENIS_PIMPINAN,
                'nik_svp' => JustifikasiDibuka::NIK_PIMPINAN,
                'periode' => (int) $validated['periode'],
            ]);
            if (! $baris->exists) {
                $baris->dibuka_oleh = (string) $request->user()->nik;
            }
            $baris->selesai_at = null;
            $baris->selesai_oleh = null;
            $baris->save();

            return response()->json([
                'pesan' => 'berhasil',
                'dibuka' => true,
                'selesai' => false,
                'selesai_info' => null,
            ]);
        }

        $svp = $this->cariSvpAktif($validated['nik_svp']);
        if (! $svp) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Karyawan yang dipilih bukan SVP aktif.',
            ], 422);
        }

        $baris = JustifikasiDibuka::firstOrNew([
            'jenis' => JustifikasiDibuka::JENIS_STAF,
            'nik_svp' => $svp->nik,
            'periode' => (int) $validated['periode'],
        ]);
        if (! $baris->exists) {
            $baris->dibuka_oleh = (string) $request->user()->nik;
        }
        $baris->selesai_at = null;
        $baris->selesai_oleh = null;
        $baris->save();

        return response()->json([
            'pesan' => 'berhasil',
            'dibuka' => true,
            'selesai' => false,
            'selesai_info' => null,
        ]);
    }

    public function tutupJustifikasi(Request $request): JsonResponse
    {
        [$jenis, $validated] = $this->validasiPermintaanAksesJustifikasi($request);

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
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function validasiPermintaanAksesJustifikasi(Request $request): array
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

        return [$jenis, $validated];
    }

    private function cariSvpAktif(string $nik): ?User
    {
        $svp = User::where('nik', $nik)
            ->where('aktif', true)
            ->where('akses', '!=', 'admin')
            ->first(['nik', 'jabatan']);

        if (! $svp || ! NilaiPakCalculator::jabatanAdalahSvp($svp->jabatan)) {
            return null;
        }

        return $svp;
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
