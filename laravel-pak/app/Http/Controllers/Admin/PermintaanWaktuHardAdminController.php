<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PermintaanWaktuHard;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin: approve/reject pengajuan karyawan utk jam ujian Hard Comp di luar jadwal normal.
 * Sisi karyawan (ajukan/lihat punya sendiri): App\Http\Controllers\PermintaanWaktuHardController.
 *
 * 1 baris = 1 keputusan (bukan grouping per-karyawan spt KpiApprovalController -- kasus ini
 * tidak perlu agregasi banyak baris per orang), jadi cukup 1 tabel pakai pakTabel() JS helper.
 */
class PermintaanWaktuHardAdminController extends Controller
{
    public function index(): View
    {
        return view('hard-comp.permintaan-waktu.index');
    }

    public function data(): JsonResponse
    {
        $data = PermintaanWaktuHard::orderByRaw("status = 'menunggu' desc")
            ->orderBy('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(function (PermintaanWaktuHard $p) {
                $pegawai = User::firstWhere('nik', $p->nik);
                $admin = $p->diproses_oleh ? User::firstWhere('nik', $p->diproses_oleh) : null;

                return [
                    'id' => $p->id,
                    'nik' => $p->nik,
                    'nama' => $pegawai->nama ?? '-',
                    'tanggal' => $p->tanggal->toDateString(),
                    'jam_mulai' => $p->jam_mulai,
                    'jam_selesai' => $p->jam_selesai,
                    'alasan' => $p->alasan,
                    'status' => $p->status,
                    'catatan_admin' => $p->catatan_admin,
                    'diproses_oleh_nama' => $admin->nama ?? null,
                ];
            });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function approve(Request $request, PermintaanWaktuHard $permintaan): JsonResponse
    {
        if ($permintaan->status !== 'menunggu') {
            return response()->json(['pesan' => 'gagal', 'error' => 'Pengajuan ini sudah diproses sebelumnya.'], 422);
        }

        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        $permintaan->update([
            'status' => 'disetujui',
            'catatan_admin' => $validated['catatan_admin'] ?? null,
            'diproses_oleh' => $request->user()->nik,
        ]);

        return response()->json(['pesan' => 'berhasil']);
    }

    public function reject(Request $request, PermintaanWaktuHard $permintaan): JsonResponse
    {
        if ($permintaan->status !== 'menunggu') {
            return response()->json(['pesan' => 'gagal', 'error' => 'Pengajuan ini sudah diproses sebelumnya.'], 422);
        }

        $validated = $request->validate([
            'catatan_admin' => ['required', 'string', 'max:500'],
        ], [
            'catatan_admin.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $permintaan->update([
            'status' => 'ditolak',
            'catatan_admin' => $validated['catatan_admin'],
            'diproses_oleh' => $request->user()->nik,
        ]);

        return response()->json(['pesan' => 'berhasil']);
    }
}
