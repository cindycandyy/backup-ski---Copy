<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanKpiIndividuRequest;
use App\Models\KpiIndividu;
use Illuminate\Http\JsonResponse;

/**
 * Admin: CRUD KPI Individu per karyawan (target KPI berbeda-beda per orang).
 * Dipanggil dari panel detail halaman Laporan KPI Individu
 * (resources/views/laporan/kpi-individu/index.blade.php), bukan halaman
 * tersendiri lagi -- karyawan_id datang dari route parameter $nik, bukan
 * dari user yang login, dan tanpa ownership-guard (admin boleh kelola siapa saja).
 */
class KpiIndividuAdminController extends Controller
{
    public function store(SimpanKpiIndividuRequest $request, string $nik): JsonResponse
    {
        $validated = $request->validated();

        if (empty($validated['id'])) {
            // Admin sudah jadi gate akhir alur approval -- KPI yg dibuat admin langsung
            // aktif, tidak perlu approve diri sendiri.
            $kpi = KpiIndividu::create([
                ...collect($validated)->except(['id'])->toArray(),
                'karyawan_id' => $nik,
                'status_approval' => 'aktif',
            ]);

            return response()->json(['pesan' => 'berhasil', 'id' => $kpi->id]);
        }

        $kpi = KpiIndividu::where('id', $validated['id'])->where('karyawan_id', $nik)->first();

        if (! $kpi) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan'], 404);
        }

        // Admin adalah gate akhir approval -- edit definisi KPI (bobot/target/dll) oleh admin
        // langsung dianggap aktif & bersihkan SEMUA jejak approval lama (atasan 1 & 2),
        // supaya tidak ada skor/catatan yang nempel dari definisi versi sebelumnya yang sudah
        // berubah. Konsisten dengan reset yang dilakukan KpiIndividuController::store() saat
        // karyawan resubmit KPI-nya sendiri.
        $kpi->update([
            ...collect($validated)->except(['id', 'periode'])->toArray(),
            'status_approval' => 'aktif',
            'skor_atasan' => null,
            'catatan_penolakan' => null,
            'ditolak_oleh' => null,
            'skor_atasan_2' => null,
            'catatan_atasan_2' => null,
            'disetujui_atasan_2_oleh' => null,
        ]);

        return response()->json(['pesan' => 'berhasil', 'id' => $kpi->id]);
    }

    public function destroy(string $nik, KpiIndividu $kpi): JsonResponse
    {
        if ($kpi->karyawan_id !== $nik) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan'], 404);
        }

        $kpi->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
