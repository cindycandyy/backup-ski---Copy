<?php

namespace App\Http\Controllers;

use App\Exports\LaporanKpiIndividuExport;
use App\Models\KpiIndividu;
use App\Models\Setting;
use App\Models\User;
use App\Services\KpiScoreCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Laporan rekap capaian KPI Individu semua karyawan, admin-only. */
class LaporanKpiIndividuController extends Controller
{
    /** Departemen contoh/testing (lihat MasterDataSeeder & DevUserSeeder), ditandai di UI. */
    private const DEPARTEMEN_CONTOH = ['SDM', 'Penjualan', 'Produksi'];

    public function __construct(private readonly KpiScoreCalculator $calculator) {}

    public function index(): View
    {
        return view('laporan.kpi-individu.index', [
            'periodeAktif' => (int) Setting::get('periode_aktif', (string) now()->year),
            'opsiDepartemen' => $this->opsiDepartemen(),
            'departemenContoh' => self::DEPARTEMEN_CONTOH,
            'opsiPeriode' => $this->opsiPeriode(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);

        return response()->json([
            'pesan' => 'berhasil',
            'data' => $this->calculator->rekapSemuaKaryawan($periode, $departemen),
        ]);
    }

    /** Export PDF rekap Laporan KPI Individu -- pola sama HasilPenilaianSkiController::exportPdf(). */
    public function exportPdf(Request $request): Response
    {
        [$periode, $departemen] = $this->ambilFilter($request);
        $data = $this->calculator->rekapSemuaKaryawan($periode, $departemen);

        $pdf = Pdf::loadView('laporan.kpi-individu.pdf', compact('data', 'periode', 'departemen'));

        return $pdf->download("laporan-kpi-individu-{$periode}.pdf");
    }

    /** Export Excel rekap Laporan KPI Individu -- pola sama HasilPenilaianSkiController::exportExcel(). */
    public function exportExcel(Request $request): BinaryFileResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);
        $data = $this->calculator->rekapSemuaKaryawan($periode, $departemen);

        return Excel::download(new LaporanKpiIndividuExport($data), "laporan-kpi-individu-{$periode}.xlsx");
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
     * Ringkasan KPI Wajib semua karyawan per periode -- nama KPI, tag Reward/Punishment, dan
     * Data Konsolidasi (Individual/Perusahaan/Departemen), semuanya disimpan inline di kolom
     * definisi (mis. "... [Reward] [Individual] [Bobot belum ditentukan...]").
     */
    public function kpiWajib(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);

        $data = KpiIndividu::query()
            ->where('sub', 'KPI Wajib')
            ->where('periode', $periode)
            ->join('users', 'users.nik', '=', 'kpi_individu.karyawan_id')
            ->orderBy('users.nama')
            ->orderByRaw('CAST(kpi_individu.no_urut AS UNSIGNED) ASC')
            ->orderBy('kpi_individu.no_urut')
            ->get(['kpi_individu.karyawan_id', 'users.nama as karyawan_nama', 'kpi_individu.nama', 'kpi_individu.definisi'])
            ->map(fn (KpiIndividu $k) => [
                'karyawan_nik' => $k->karyawan_id,
                'karyawan_nama' => $k->karyawan_nama,
                'kpi_wajib' => $k->nama,
                'reward_punishment' => preg_match('/\[(Reward\/Punishment|Reward|Punishment)\]/', $k->definisi, $m) ? $m[1] : '-',
                'data_konsolidasi' => preg_match('/\[(Individual|Perusahaan|Departemen)\]/', $k->definisi, $m) ? $m[1] : '-',
            ]);

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    /** Rincian per-KPI (progress bar Q1-Q4) untuk 1 karyawan -- panel detail. */
    public function lihatKpi(KpiIndividu $kpi): JsonResponse
    {
        $satuan = $kpi->satuan_realisasi ?: $kpi->satuan;

        return response()->json([
            'pesan' => 'berhasil',
            'kpi' => $kpi,
            'satuan' => $satuan,
            'karyawan_nama' => User::firstWhere('nik', $kpi->karyawan_id)->nama ?? '-',
            'capaian' => $kpi->capaianKuartal()->with('dokumen')->where('tahun', $kpi->periode)->orderBy('kuartal')->get()
                ->map(fn ($c) => [
                    'kuartal' => $c->kuartal,
                    'persentase' => $c->persentase_capaian,
                    'target_angka' => $c->target_angka !== null ? (float) $c->target_angka : null,
                    'realisasi' => $c->realisasi !== null ? (float) $c->realisasi : null,
                    'satuan' => $satuan,
                    'status' => $c->status_penilaian,
                    'skor_final' => $c->skor_final,
                    'catatan_karyawan' => $c->catatan_karyawan,
                    'catatan_atasan_2' => $c->catatan_atasan_2,
                    'dokumen' => $c->namaFileDokumen(),
                ]),
        ]);
    }

    public function detail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
        ]);

        $hasil = $this->calculator->rekapDetailKaryawan($validated['nik'], (int) $validated['periode']);

        return response()->json(['pesan' => 'berhasil'] + $hasil);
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

    /**
     * Periode yang punya data KPI, terbaru dulu. Tahun berjalan selalu disertakan
     * (meski belum ada KPI sama sekali) supaya admin tetap bisa pilih periode aktif.
     *
     * @return list<int>
     */
    private function opsiPeriode(): array
    {
        $periodeAda = KpiIndividu::query()->distinct()->pluck('periode')->map(fn ($p) => (int) $p);

        return $periodeAda->push(now()->year)->unique()->sortDesc()->values()->all();
    }
}
