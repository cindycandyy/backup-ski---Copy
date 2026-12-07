<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KpiCapaianDokumen;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\KpiPunishmentReward;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Reset (hapus permanen) SELURUH data KPI Individu -- kpi_individu, kpi_capaian_kuartal,
 * kpi_capaian_dokumen (cascade), kpi_riwayat_approval (cascade), dan kpi_punishment_reward
 * (tidak ter-cascade, dihapus manual). File evidence fisik di storage juga dihapus,
 * karena DB cascade tidak menyentuh filesystem. Aksi destruktif tanpa undo -- wajib
 * konfirmasi eksplisit dari client (lihat `dikonfirmasi` di reset()).
 */
class ResetKpiController extends Controller
{
    public function index(): View
    {
        return view('master-data.reset-kpi');
    }

    public function pratinjau(): JsonResponse
    {
        return response()->json([
            'pesan' => 'berhasil',
            'jumlah' => [
                'kpi_individu' => KpiIndividu::count(),
                'kpi_capaian_kuartal' => KpiCapaianKuartal::withoutGlobalScope('terkirim')->count(),
                'kpi_capaian_dokumen' => KpiCapaianDokumen::count(),
                'kpi_punishment_reward' => KpiPunishmentReward::count(),
            ],
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dikonfirmasi' => ['required', 'accepted'],
        ], [
            'dikonfirmasi.accepted' => 'Konfirmasi reset harus dicentang terlebih dahulu.',
        ]);

        $jumlah = DB::transaction(function () {
            $jumlah = [
                'kpi_individu' => KpiIndividu::count(),
                'kpi_capaian_kuartal' => KpiCapaianKuartal::withoutGlobalScope('terkirim')->count(),
                'kpi_capaian_dokumen' => KpiCapaianDokumen::count(),
                'kpi_punishment_reward' => KpiPunishmentReward::count(),
            ];

            $fileList = KpiCapaianDokumen::pluck('nama_file')
                ->merge(KpiCapaianKuartal::withoutGlobalScope('terkirim')->whereNotNull('dokumen_pendukung')->pluck('dokumen_pendukung'))
                ->filter()
                ->unique();

            foreach ($fileList as $namaFile) {
                Storage::disk('public')->delete('fileKpiIndividu/'.$namaFile);
            }

            KpiPunishmentReward::query()->delete();
            KpiIndividu::query()->delete();

            return $jumlah;
        });

        Log::warning('Reset seluruh data KPI', [
            'oleh' => $request->user()->nik,
            'jumlah_terhapus' => $jumlah,
        ]);

        return response()->json(['pesan' => 'berhasil', 'jumlah_terhapus' => $jumlah]);
    }
}
