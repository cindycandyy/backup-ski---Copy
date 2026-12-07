<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KpiIndividu;
use App\Models\KpiRiwayatApproval;
use App\Services\JadwalApprovalKpi;
use App\Support\PegawaiLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Admin: gate akhir approval KPI Individu (setelah disetujui atasan 1 & 2). Approve/tolak
 * PER-ORANG sama seperti gate Atasan 2 -- 1x aksi berlaku utk semua KPI milik 1 karyawan
 * sekaligus, TANPA catatan wajib saat approve (beda dari Atasan 2).
 */
class KpiApprovalController extends Controller
{
    public function __construct(private readonly JadwalApprovalKpi $jadwal) {}

    /** Daftar karyawan (bukan per-KPI) yang punya usulan KPI menunggu approval admin. */
    public function dataPending(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);

        $kpiList = KpiIndividu::where('periode', $periode)
            ->where('status_approval', 'menunggu_admin')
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
                    'kpi_list' => $kpiList->map(fn (KpiIndividu $kpi) => [
                        'id' => $kpi->id,
                        'nama' => $kpi->nama,
                        'induk' => $kpi->induk,
                        'target' => $kpi->target,
                        'bobot' => (float) $kpi->bobot,
                        'skor_atasan' => $kpi->skor_atasan,
                        'skor_atasan_2' => $kpi->skor_atasan_2,
                        'catatan_atasan_2' => $kpi->catatan_atasan_2,
                        'definisi' => $kpi->definisi,
                        'tujuan_kpi' => $kpi->tujuan_kpi,
                        'formula_penilaian' => $kpi->formula_penilaian,
                    ])->values(),
                ];
            })
            ->values();

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    /** Kembalikan SATU KPI untuk direvisi; KPI lain milik karyawan itu tetap menunggu admin. */
    public function revisi(Request $request, KpiIndividu $kpi): JsonResponse
    {
        $validated = $request->validate(
            ['catatan' => ['required', 'string', 'max:1000']],
            ['catatan.required' => 'Isi dulu apa yang perlu diperbaiki.'],
        );

        if ($alasan = $this->jadwal->alasanTertutup('admin')) {
            return response()->json(['pesan' => 'gagal', 'error' => $alasan], 422);
        }

        $berhasil = DB::transaction(function () use ($kpi, $request, $validated) {
            $terkunci = KpiIndividu::whereKey($kpi->id)->lockForUpdate()->first();

            if (! $terkunci || $terkunci->status_approval !== 'menunggu_admin') {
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
                'tingkat' => 'admin',
                'oleh' => $request->user()->nik,
                'catatan' => $validated['catatan'],
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI ini sudah diproses sebelumnya'], 404);
        }

        Log::info('KPI target diminta revisi admin', ['kpi_id' => $kpi->id, 'karyawan' => $kpi->karyawan_id, 'oleh' => $request->user()->nik]);

        return response()->json(['pesan' => 'berhasil']);
    }

    public function approve(Request $request, string $nik): JsonResponse
    {
        $validated = $request->validate([
            'catatan_approve' => ['nullable', 'string', 'max:1000'],
        ]);

        $periode = (int) $request->query('periode', now()->year);

        if ($alasan = $this->jadwal->alasanTertutup('admin')) {
            return response()->json(['pesan' => 'gagal', 'error' => $alasan], 422);
        }

        $kpiIds = DB::transaction(function () use ($nik, $periode, $request, $validated) {
            // lockForUpdate DI DALAM transaksi -- cegah 2 admin approve/reject NIK yang sama
            // nyaris bersamaan lolos pengecekan status yg sama-sama masih "menunggu_admin".
            $kpiIds = KpiIndividu::where('karyawan_id', $nik)
                ->where('periode', $periode)
                ->where('status_approval', 'menunggu_admin')
                ->lockForUpdate()
                ->pluck('id');

            if ($kpiIds->isEmpty()) {
                return null;
            }

            KpiIndividu::whereIn('id', $kpiIds)->update(['status_approval' => 'aktif']);

            $now = now();
            KpiRiwayatApproval::insert($kpiIds->map(fn ($id) => [
                'kpi_individu_id' => $id,
                'fase' => 'target_kpi',
                'aksi' => 'approve',
                'tingkat' => 'admin',
                'oleh' => $request->user()->nik,
                'catatan' => $validated['catatan_approve'] ?? null,
                'created_at' => $now,
            ])->all());

            return $kpiIds;
        });

        if ($kpiIds === null) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Tidak ada KPI yang menunggu persetujuan untuk karyawan ini'], 404);
        }

        Log::info('KPI target di-approve admin', ['karyawan' => $nik, 'jumlah_kpi' => $kpiIds->count(), 'oleh' => $request->user()->nik]);

        return response()->json(['pesan' => 'berhasil']);
    }

    public function reject(Request $request, string $nik): JsonResponse
    {
        $validated = $request->validate([
            'catatan_penolakan' => ['required', 'string', 'max:1000'],
        ]);

        $periode = (int) $request->query('periode', now()->year);

        if ($alasan = $this->jadwal->alasanTertutup('admin')) {
            return response()->json(['pesan' => 'gagal', 'error' => $alasan], 422);
        }

        $kpiIds = DB::transaction(function () use ($nik, $periode, $request, $validated) {
            $kpiIds = KpiIndividu::where('karyawan_id', $nik)
                ->where('periode', $periode)
                ->where('status_approval', 'menunggu_admin')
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
                'tingkat' => 'admin',
                'oleh' => $request->user()->nik,
                'catatan' => $validated['catatan_penolakan'],
                'created_at' => $now,
            ])->all());

            return $kpiIds;
        });

        if ($kpiIds === null) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Tidak ada KPI yang menunggu persetujuan untuk karyawan ini'], 404);
        }

        Log::info('KPI target ditolak admin', ['karyawan' => $nik, 'jumlah_kpi' => $kpiIds->count(), 'oleh' => $request->user()->nik]);

        return response()->json(['pesan' => 'berhasil']);
    }
}
