<?php

namespace App\Http\Controllers;

use App\Models\AtasanKaryawan;
use App\Models\KpiIndividu;
use App\Models\Setting;
use App\Models\User;
use App\Services\KpiScoreCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Dashboard atasan: approve/reject usulan KPI karyawan bawahan + skor 1-4, rekap, riwayat. */
class AtasanKpiController extends Controller
{
    public function __construct(private readonly KpiScoreCalculator $calculator) {}

    public function index(): View
    {
        return view('atasan.kpi.index', [
            'periodeAktif' => (int) Setting::get('periode_aktif', (string) now()->year),
        ]);
    }

    public function dataPending(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $niks = $this->karyawanSaya($request, $periode);

        $data = KpiIndividu::whereIn('karyawan_id', $niks)
            ->where('periode', $periode)
            ->where('status_approval', 'menunggu_atasan')
            ->orderBy('karyawan_id')
            ->orderBy('id')
            ->get()
            ->map(fn (KpiIndividu $kpi) => $this->formatKpi($kpi));

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function dataRiwayat(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $niks = $this->karyawanSaya($request, $periode);

        $data = KpiIndividu::whereIn('karyawan_id', $niks)
            ->where('periode', $periode)
            ->whereNotNull('skor_atasan')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (KpiIndividu $kpi) => $this->formatKpi($kpi));

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function dataRekapKaryawan(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $niks = $this->karyawanSaya($request, $periode);

        $data = $this->calculator->rekapSemuaKaryawan($periode)
            ->filter(fn (array $r) => in_array($r['nik'], $niks->all(), true))
            ->values();

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function approve(Request $request, KpiIndividu $kpi): JsonResponse
    {
        $validated = $request->validate([
            'skor_atasan' => ['required', 'integer', 'min:1', 'max:4'],
        ]);

        if (! $this->bolehDiproses($request, $kpi)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan bawahan Anda'], 404);
        }

        $kpi->update([
            'status_approval' => 'menunggu_admin',
            'skor_atasan' => $validated['skor_atasan'],
            'catatan_penolakan' => null,
            'ditolak_oleh' => null,
        ]);

        return response()->json(['pesan' => 'berhasil']);
    }

    public function reject(Request $request, KpiIndividu $kpi): JsonResponse
    {
        $validated = $request->validate([
            'skor_atasan' => ['required', 'integer', 'min:1', 'max:4'],
            'catatan_penolakan' => ['required', 'string', 'max:1000'],
        ]);

        if (! $this->bolehDiproses($request, $kpi)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan bawahan Anda'], 404);
        }

        $kpi->update([
            'status_approval' => 'ditolak',
            'skor_atasan' => $validated['skor_atasan'],
            'catatan_penolakan' => $validated['catatan_penolakan'],
            'ditolak_oleh' => $request->user()->nik,
        ]);

        return response()->json(['pesan' => 'berhasil']);
    }

    /** NIK karyawan yang di-assign ke atasan yang login, periode tertentu. */
    private function karyawanSaya(Request $request, int $periode)
    {
        return AtasanKaryawan::where('atasan_nik', $request->user()->nik)
            ->where('periode', $periode)
            ->pluck('karyawan_nik');
    }

    private function bolehDiproses(Request $request, KpiIndividu $kpi): bool
    {
        return AtasanKaryawan::where('atasan_nik', $request->user()->nik)
            ->where('karyawan_nik', $kpi->karyawan_id)
            ->where('periode', $kpi->periode)
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatKpi(KpiIndividu $kpi): array
    {
        $pegawai = User::firstWhere('nik', $kpi->karyawan_id);

        return [
            'id' => $kpi->id,
            'karyawan_nik' => $kpi->karyawan_id,
            'karyawan_nama' => $pegawai->nama ?? '-',
            'nama' => $kpi->nama,
            'sub' => $kpi->sub,
            'tipe_kpi' => $kpi->tipe_kpi,
            'target' => $kpi->target,
            'bobot' => (float) $kpi->bobot,
            'polaritas' => $kpi->polaritas,
            'definisi' => $kpi->definisi,
            'tujuan_kpi' => $kpi->tujuan_kpi,
            'formula_penilaian' => $kpi->formula_penilaian,
            'status_approval' => $kpi->status_approval,
            'skor_atasan' => $kpi->skor_atasan,
            'catatan_penolakan' => $kpi->catatan_penolakan,
            'ditolak_oleh' => $kpi->ditolak_oleh,
        ];
    }
}
