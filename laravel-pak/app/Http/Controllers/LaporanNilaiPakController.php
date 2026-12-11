<?php

namespace App\Http\Controllers;

use App\Exports\LaporanNilaiPakExport;
use App\Models\PenyesuaianPak;
use App\Models\Setting;
use App\Models\User;
use App\Services\NilaiPakCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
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
        $validator = Validator::make($request->all(), [
            'periode' => ['required', 'digits:4'],
            'data' => ['required', 'array', 'min:1'],
            'data.*.nik' => ['required', 'string', 'max:20'],
            'data.*.nilai' => ['required', 'numeric'],
            'data.*.alasan' => ['nullable', 'string', 'max:1000'],
        ], [
            'periode.required' => 'Periode wajib diisi.',
            'periode.digits' => 'Periode harus 4 digit tahun.',
            'data.required' => 'Data penyesuaian wajib diisi.',
            'data.array' => 'Format data penyesuaian tidak valid.',
            'data.min' => 'Minimal harus ada 1 data penyesuaian.',
            'data.*.nik.required' => 'NIK karyawan wajib diisi.',
            'data.*.nilai.required' => 'Nilai penyesuaian wajib diisi.',
            'data.*.nilai.numeric' => 'Nilai penyesuaian harus berupa angka.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $periode = (int) $validated['periode'];
        $items = $validated['data'];

        $niks = collect($items)->pluck('nik')->unique()->values()->all();
        $karyawanByNik = User::whereIn('nik', $niks)
            ->where('aktif', true)
            ->where('akses', '!=', 'admin')
            ->get(['nik', 'nama'])
            ->keyBy('nik');

        $batas = NilaiPakCalculator::BATAS_PENYESUAIAN;
        $errors = [];
        $siapSimpan = [];

        foreach ($items as $item) {
            $nik = (string) $item['nik'];
            $karyawan = $karyawanByNik->get($nik);
            if (! $karyawan) {
                $errors[] = "NIK {$nik} tidak ditemukan atau bukan karyawan aktif non-admin.";

                continue;
            }

            $label = "{$karyawan->nama} ({$nik})";
            $nilaiRaw = (float) $item['nilai'];

            if ($nilaiRaw < -$batas - 1e-9 || $nilaiRaw > $batas + 1e-9) {
                $errors[] = "Nilai penyesuaian untuk {$label} harus antara -".number_format($batas, 2).' dan +'.number_format($batas, 2).'.';

                continue;
            }

            $kelipatan = $nilaiRaw / 0.05;
            if (abs($kelipatan - round($kelipatan)) > 1e-6) {
                $errors[] = "Nilai penyesuaian untuk {$label} harus kelipatan 0.05.";

                continue;
            }

            $nilai = round($nilaiRaw, 2);
            if (abs($nilai) < 1e-9) {
                $nilai = 0.0;
            }

            $alasan = trim((string) ($item['alasan'] ?? ''));
            if ($nilai !== 0.0 && mb_strlen($alasan) < 5) {
                $errors[] = "Alasan penyesuaian untuk {$label} wajib diisi minimal 5 karakter.";

                continue;
            }

            $hasil = $this->calculator->hitungSatuKaryawan($nik, $periode, null);
            if ($hasil['nilai_pak'] === null) {
                $errors[] = "Nilai PAK untuk {$label} belum final sehingga tidak dapat disesuaikan.";

                continue;
            }

            $siapSimpan[] = [
                'nik' => $nik,
                'nilai' => $nilai,
                'alasan' => $alasan,
            ];
        }

        if ($errors !== []) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => $errors[0],
                'errors' => ['data' => $errors],
            ], 422);
        }

        $diubahOleh = (string) $request->user()->nik;

        DB::transaction(function () use ($siapSimpan, $periode, $diubahOleh) {
            foreach ($siapSimpan as $baris) {
                if ($baris['nilai'] === 0.0) {
                    PenyesuaianPak::where('nik', $baris['nik'])
                        ->where('periode', $periode)
                        ->delete();

                    continue;
                }

                PenyesuaianPak::updateOrCreate(
                    ['nik' => $baris['nik'], 'periode' => $periode],
                    [
                        'nilai' => $baris['nilai'],
                        'alasan' => $baris['alasan'],
                        'diubah_oleh' => $diubahOleh,
                    ]
                );
            }
        });

        return response()->json(['pesan' => 'berhasil']);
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
