<?php

namespace App\Http\Controllers;

use App\Models\AtasanKaryawan;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\KpiRiwayatApproval;
use App\Models\Setting;
use App\Models\User;
use App\Services\JadwalApprovalKpi;
use App\Services\KpiScoreCalculator;
use App\Support\PegawaiLookup;
use Illuminate\Support\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/** Dashboard atasan: approve/reject usulan KPI karyawan bawahan (murni approve/tolak, tanpa skor -- skor 1-4 khusus penilaian capaian di Fase 2), rekap, riwayat. */
class AtasanKpiController extends Controller
{
    public function __construct(
        private readonly KpiScoreCalculator $calculator,
        private readonly JadwalApprovalKpi $jadwal,
    ) {}

    public function index(Request $request): View
    {
        return view('atasan.kpi.index', [
            'jenis' => $request->query('jenis') === 'capaian' ? 'capaian' : 'target',
            'periodeAktif' => (int) Setting::get('periode_aktif', (string) now()->year),
        ]);
    }

    public function dataPending(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $niks = $this->karyawanSaya($request, $periode);
        $karyawanNik = $request->query('karyawan');

        $pegawaiByNik = PegawaiLookup::byNik($niks);

        $data = KpiIndividu::whereIn('karyawan_id', $niks)
            ->where('periode', $periode)
            ->where('status_approval', 'menunggu_atasan')
            ->when($karyawanNik, fn ($q) => $q->where('karyawan_id', $karyawanNik))
            ->orderBy('karyawan_id')
            ->orderBy('id')
            ->get()
            ->map(fn (KpiIndividu $kpi) => $this->formatKpi($kpi, $pegawaiByNik));

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function dataRiwayat(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $niks = $this->karyawanSaya($request, $periode);

        // Riwayat = KPI anggota tim langsung + apa pun yang pernah diputuskan sendiri
        // (keputusan sebagai Atasan 2 untuk orang yang bukan anggota tim langsung).
        $sayaProses = KpiRiwayatApproval::where('oleh', $request->user()->nik);

        if ($request->query('jenis') === 'capaian') {
            $idDiproses = (clone $sayaProses)->where('fase', 'capaian')->pluck('kpi_capaian_kuartal_id');

            $capaian = KpiCapaianKuartal::with('kpiIndividu')
                ->whereHas('kpiIndividu', fn ($q) => $q->where('periode', $periode))
                ->where(fn ($q) => $q->whereIn('id', $idDiproses)->orWhere(fn ($tim) => $tim
                    ->whereHas('kpiIndividu', fn ($k) => $k->whereIn('karyawan_id', $niks))
                    ->whereIn('status_penilaian', ['menunggu_atasan_2', 'menunggu_admin', 'disetujui', 'dikembalikan'])))
                ->orderByDesc('updated_at')
                ->get();

            $pegawaiByNik = PegawaiLookup::byNik($capaian->pluck('kpiIndividu.karyawan_id'));

            $data = $capaian->map(fn (KpiCapaianKuartal $c) => [
                    'karyawan_nik' => $c->kpiIndividu->karyawan_id,
                    'karyawan_nama' => $pegawaiByNik->get($c->kpiIndividu->karyawan_id)->nama ?? '-',
                    'kpi_nama' => $c->kpiIndividu->nama,
                    'kuartal' => $c->kuartal,
                    'skor_final' => $c->skor_final,
                    'frekuensi' => $c->kpiIndividu->frekuensi,
                    'nama' => $c->kpiIndividu->nama.' ('.$c->kuartal.($c->skor_final ? ', nilai '.$c->skor_final : '').')',
                    'status_approval' => $c->status_penilaian,
                    'catatan_penolakan' => $c->status_penilaian === 'dikembalikan' ? $c->catatan_pengembalian : null,
                ]);

            return response()->json(['pesan' => 'berhasil', 'data' => $data]);
        }

        $idDiproses = (clone $sayaProses)->where('fase', 'target_kpi')->pluck('kpi_individu_id');

        $kpiList = KpiIndividu::where('periode', $periode)
            ->where(fn ($q) => $q->whereIn('id', $idDiproses)->orWhere(fn ($tim) => $tim
                ->whereIn('karyawan_id', $niks)
                ->whereIn('status_approval', ['menunggu_atasan_2', 'menunggu_admin', 'aktif', 'ditolak', 'revisi'])))
            ->bukanWajib()
            ->orderByDesc('updated_at')
            ->get();

        $pegawaiByNik = PegawaiLookup::byNik($kpiList->pluck('karyawan_id'));
        $data = $kpiList->map(fn (KpiIndividu $kpi) => $this->formatKpi($kpi, $pegawaiByNik));

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function approve(Request $request, KpiIndividu $kpi): JsonResponse
    {
        if (! $this->bolehDiproses($request, $kpi)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan anggota tim Anda'], 404);
        }

        if ($alasan = $this->jadwal->alasanTertutup('atasan1')) {
            return response()->json(['pesan' => 'gagal', 'error' => $alasan], 422);
        }

        DB::transaction(function () use ($kpi, $request) {
            $kpi->update([
                'status_approval' => 'menunggu_atasan_2',
                'catatan_penolakan' => null,
                'ditolak_oleh' => null,
            ]);

            KpiRiwayatApproval::create([
                'kpi_individu_id' => $kpi->id,
                'fase' => 'target_kpi',
                'aksi' => 'approve',
                'tingkat' => 'atasan_1',
                'oleh' => $request->user()->nik,
                'created_at' => now(),
            ]);
        });

        Log::info('KPI target di-approve atasan', ['kpi_id' => $kpi->id, 'karyawan' => $kpi->karyawan_id, 'oleh' => $request->user()->nik]);

        return response()->json(['pesan' => 'berhasil']);
    }

    public function reject(Request $request, KpiIndividu $kpi): JsonResponse
    {
        $validated = $request->validate([
            'catatan_penolakan' => ['required', 'string', 'max:1000'],
            'jenis' => ['nullable', 'in:revisi,tolak'],
        ]);

        if (! $this->bolehDiproses($request, $kpi)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan anggota tim Anda'], 404);
        }

        if ($alasan = $this->jadwal->alasanTertutup('atasan1')) {
            return response()->json(['pesan' => 'gagal', 'error' => $alasan], 422);
        }

        $revisi = ($validated['jenis'] ?? 'tolak') === 'revisi';

        DB::transaction(function () use ($kpi, $request, $validated, $revisi) {
            $kpi->update([
                'status_approval' => $revisi ? 'revisi' : 'ditolak',
                'catatan_penolakan' => $validated['catatan_penolakan'],
                'ditolak_oleh' => $request->user()->nik,
            ]);

            KpiRiwayatApproval::create([
                'kpi_individu_id' => $kpi->id,
                'fase' => 'target_kpi',
                'aksi' => $revisi ? 'kembalikan' : 'reject',
                'tingkat' => 'atasan_1',
                'oleh' => $request->user()->nik,
                'catatan' => $validated['catatan_penolakan'],
                'created_at' => now(),
            ]);
        });

        Log::info('KPI target ditolak atasan', ['kpi_id' => $kpi->id, 'karyawan' => $kpi->karyawan_id, 'oleh' => $request->user()->nik]);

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
     * @param  Collection<string, User>|null  $pegawaiByNik  batch lookup opsional (lihat
     *         PegawaiLookup::byNik) -- kalau tidak dikasih, fallback query 1 NIK saja.
     * @return array<string, mixed>
     */
    private function formatKpi(KpiIndividu $kpi, ?Collection $pegawaiByNik = null): array
    {
        $pegawai = $pegawaiByNik?->get($kpi->karyawan_id) ?? User::firstWhere('nik', $kpi->karyawan_id);

        return [
            'id' => $kpi->id,
            'karyawan_nik' => $kpi->karyawan_id,
            'karyawan_nama' => $pegawai->nama ?? '-',
            'nama' => $kpi->nama,
            'induk' => $kpi->induk,
            'sub' => $kpi->sub,
            'tipe_kpi' => $kpi->tipe_kpi,
            'target' => $kpi->target,
            'bobot' => (float) $kpi->bobot,
            'polaritas' => $kpi->polaritas,
            'definisi' => $kpi->definisi,
            'tujuan_kpi' => $kpi->tujuan_kpi,
            'formula_penilaian' => $kpi->formula_penilaian,
            ...$kpi->only([
                'kriteria_penilaian', 'satuan', 'data_konsolidasi', 'data_producer', 'frekuensi', 'tipe_validitas',
                'kriteria_skor_4', 'kriteria_skor_3', 'kriteria_skor_2', 'kriteria_skor_1',
            ]),
            'status_approval' => $kpi->status_approval,
            'skor_atasan' => $kpi->skor_atasan,
            'skor_atasan_2' => $kpi->skor_atasan_2,
            'catatan_penolakan' => $kpi->catatan_penolakan,
            'ditolak_oleh' => $kpi->ditolak_oleh,
        ];
    }
}
