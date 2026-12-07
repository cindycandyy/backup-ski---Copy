<?php

namespace App\Http\Controllers;

use App\Models\AtasanKaryawan;
use App\Models\KpiIndividu;
use App\Models\KpiRiwayatApproval;
use App\Services\JadwalApprovalKpi;
use App\Support\PegawaiLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Gate ke-2 rantai approval TARGET KPI: atasan dari atasan (C) approve usulan KPI yang
 * sudah di-approve atasan langsung (B), baru lanjut ke admin. Beda dari gate B (yang tetap
 * per-KPI): gate ini approve/tolak PER-ORANG -- 1x aksi berlaku utk SEMUA KPI milik 1
 * karyawan sekaligus, tidak bisa approve sebagian & tolak sebagian. Approve WAJIB disertai
 * catatan (`catatan_atasan_2`), beda dari tolak yg catatannya sudah wajib sejak awal.
 *
 * Untuk target KPI reject = akhir alur (balik ke karyawan utk revisi & ajukan ulang dari
 * awal), BUKAN dikembalikan ke B seperti capaian -- target KPI tidak punya konsep "revisi minor".
 */
class AtasanKpiApprovalController extends Controller
{
    public function __construct(private readonly JadwalApprovalKpi $jadwal) {}

    /** C: daftar karyawan (bukan per-KPI) yang punya usulan KPI menunggu persetujuan C. */
    public function dataPendingAtasan2(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $karyawanNiks = $this->karyawanDalamRantaiSaya($request, $periode);

        $kpiList = KpiIndividu::whereIn('karyawan_id', $karyawanNiks)
            ->where('periode', $periode)
            ->where('status_approval', 'menunggu_atasan_2')
            ->orderBy('karyawan_id')
            ->orderBy('id')
            ->get();

        $pegawaiByNik = PegawaiLookup::byNik($kpiList->pluck('karyawan_id'));

        $data = $kpiList
            ->groupBy('karyawan_id')
            ->map(function ($kpiList, $nik) use ($pegawaiByNik) {
                $pegawai = $pegawaiByNik->get($nik);

                return [
                    'karyawan_nik' => $nik,
                    'karyawan_nama' => $pegawai->nama ?? '-',
                    'jumlah_kpi' => KpiIndividu::jumlahKpiUtama($kpiList),
                    'kpi_list' => $kpiList->map(fn (KpiIndividu $kpi) => $this->formatKpi($kpi))->values(),
                ];
            })
            ->values();

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function approveAtasan2(Request $request, string $nik): JsonResponse
    {
        $validated = $request->validate([
            'catatan_atasan_2' => ['required', 'string', 'max:1000'],
        ]);

        $periode = (int) $request->query('periode', now()->year);

        if (! $this->bolehDiprosesC($request, $nik, $periode)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Karyawan tidak ditemukan atau bukan bagian tim Anda'], 404);
        }

        if ($alasan = $this->jadwal->alasanTertutup('atasan2')) {
            return response()->json(['pesan' => 'gagal', 'error' => $alasan], 422);
        }

        $kpiIds = DB::transaction(function () use ($nik, $periode, $request, $validated) {
            $kpiIds = KpiIndividu::where('karyawan_id', $nik)
                ->where('periode', $periode)
                ->where('status_approval', 'menunggu_atasan_2')
                ->lockForUpdate()
                ->pluck('id');

            if ($kpiIds->isEmpty()) {
                return null;
            }

            KpiIndividu::whereIn('id', $kpiIds)->update([
                'status_approval' => 'menunggu_admin',
                'disetujui_atasan_2_oleh' => $request->user()->nik,
                'catatan_atasan_2' => $validated['catatan_atasan_2'],
                'catatan_penolakan' => null,
                'ditolak_oleh' => null,
            ]);

            $now = now();
            KpiRiwayatApproval::insert($kpiIds->map(fn ($id) => [
                'kpi_individu_id' => $id,
                'fase' => 'target_kpi',
                'aksi' => 'approve',
                'tingkat' => 'atasan_2',
                'oleh' => $request->user()->nik,
                'catatan' => $validated['catatan_atasan_2'],
                'created_at' => $now,
            ])->all());

            return $kpiIds;
        });

        if ($kpiIds === null) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Tidak ada KPI yang menunggu persetujuan Anda utk karyawan ini'], 404);
        }

        return response()->json(['pesan' => 'berhasil']);
    }

    public function rejectAtasan2(Request $request, string $nik): JsonResponse
    {
        $validated = $request->validate([
            'catatan_penolakan' => ['required', 'string', 'max:1000'],
        ]);

        $periode = (int) $request->query('periode', now()->year);

        if (! $this->bolehDiprosesC($request, $nik, $periode)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Karyawan tidak ditemukan atau bukan bagian tim Anda'], 404);
        }

        if ($alasan = $this->jadwal->alasanTertutup('atasan2')) {
            return response()->json(['pesan' => 'gagal', 'error' => $alasan], 422);
        }

        $kpiIds = DB::transaction(function () use ($nik, $periode, $request, $validated) {
            $kpiIds = KpiIndividu::where('karyawan_id', $nik)
                ->where('periode', $periode)
                ->where('status_approval', 'menunggu_atasan_2')
                ->lockForUpdate()
                ->pluck('id');

            if ($kpiIds->isEmpty()) {
                return null;
            }

            KpiIndividu::whereIn('id', $kpiIds)->update([
                'status_approval' => 'ditolak',
                'catatan_penolakan' => $validated['catatan_penolakan'],
                'ditolak_oleh' => $request->user()->nik,
            ]);

            $now = now();
            KpiRiwayatApproval::insert($kpiIds->map(fn ($id) => [
                'kpi_individu_id' => $id,
                'fase' => 'target_kpi',
                'aksi' => 'reject',
                'tingkat' => 'atasan_2',
                'oleh' => $request->user()->nik,
                'catatan' => $validated['catatan_penolakan'],
                'created_at' => $now,
            ])->all());

            return $kpiIds;
        });

        if ($kpiIds === null) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Tidak ada KPI yang menunggu persetujuan Anda utk karyawan ini'], 404);
        }

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Kembalikan SATU KPI untuk direvisi; KPI lain milik karyawan itu tetap menunggu C. */
    public function revisiKpi(Request $request, KpiIndividu $kpi): JsonResponse
    {
        $validated = $request->validate(
            ['catatan' => ['required', 'string', 'max:1000']],
            ['catatan.required' => 'Isi dulu apa yang perlu diperbaiki.'],
        );

        if (! $this->bolehDiprosesC($request, $kpi->karyawan_id, (int) $kpi->periode)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan bagian tim Anda'], 404);
        }

        if ($alasan = $this->jadwal->alasanTertutup('atasan2')) {
            return response()->json(['pesan' => 'gagal', 'error' => $alasan], 422);
        }

        $berhasil = DB::transaction(function () use ($kpi, $request, $validated) {
            $terkunci = KpiIndividu::whereKey($kpi->id)->lockForUpdate()->first();

            if (! $terkunci || $terkunci->status_approval !== 'menunggu_atasan_2') {
                return false;
            }

            $terkunci->update([
                'status_approval' => 'revisi',
                'catatan_penolakan' => $validated['catatan'],
                'ditolak_oleh' => $request->user()->nik,
            ]);

            KpiRiwayatApproval::create([
                'kpi_individu_id' => $kpi->id,
                'fase' => 'target_kpi',
                'aksi' => 'kembalikan',
                'tingkat' => 'atasan_2',
                'oleh' => $request->user()->nik,
                'catatan' => $validated['catatan'],
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI ini sudah diproses sebelumnya'], 404);
        }

        return response()->json(['pesan' => 'berhasil']);
    }

    /** NIK semua karyawan (A) yg atasan langsungnya (B) adalah bawahan dari C yang login. */
    private function karyawanDalamRantaiSaya(Request $request, int $periode): array
    {
        $cNik = $request->user()->nik;
        $bNiks = AtasanKaryawan::where('atasan_nik', $cNik)->where('periode', $periode)->pluck('karyawan_nik');

        return AtasanKaryawan::whereIn('atasan_nik', $bNiks)->where('periode', $periode)->pluck('karyawan_nik')->all();
    }

    private function bolehDiprosesC(Request $request, string $nik, int $periode): bool
    {
        $bNik = AtasanKaryawan::where('karyawan_nik', $nik)->where('periode', $periode)->value('atasan_nik');

        if (! $bNik) {
            return false;
        }

        return AtasanKaryawan::where('atasan_nik', $request->user()->nik)->where('karyawan_nik', $bNik)->where('periode', $periode)->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatKpi(KpiIndividu $kpi): array
    {
        return [
            'id' => $kpi->id,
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
            'status_approval' => $kpi->status_approval,
            'skor_atasan' => $kpi->skor_atasan,
        ];
    }
}
