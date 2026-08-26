<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PermintaanWaktuHard;
use App\Support\PegawaiLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $permintaanList = PermintaanWaktuHard::orderByRaw("status = 'menunggu' desc")
            ->orderBy('tanggal')
            ->orderByDesc('id')
            ->get();

        $nikList = $permintaanList->pluck('nik')->merge($permintaanList->pluck('diproses_oleh'))->filter();
        $pegawaiByNik = PegawaiLookup::byNik($nikList);

        $data = $permintaanList
            ->map(function (PermintaanWaktuHard $p) use ($pegawaiByNik) {
                $pegawai = $pegawaiByNik->get($p->nik);
                $admin = $p->diproses_oleh ? $pegawaiByNik->get($p->diproses_oleh) : null;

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
        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        // lockForUpdate DI DALAM transaksi (bukan cek $permintaan yg sudah di-resolve sebelum
        // method ini dipanggil) -- cegah 2 admin approve+reject pengajuan yg sama bersamaan.
        $berhasil = DB::transaction(function () use ($permintaan, $request, $validated) {
            $terkunci = PermintaanWaktuHard::whereKey($permintaan->id)->lockForUpdate()->first();

            if (! $terkunci || $terkunci->status !== 'menunggu') {
                return false;
            }

            $terkunci->update([
                'status' => 'disetujui',
                'catatan_admin' => $validated['catatan_admin'] ?? null,
                'diproses_oleh' => $request->user()->nik,
            ]);

            return true;
        });

        if (! $berhasil) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Pengajuan ini sudah diproses sebelumnya.'], 422);
        }

        return response()->json(['pesan' => 'berhasil']);
    }

    public function reject(Request $request, PermintaanWaktuHard $permintaan): JsonResponse
    {
        $validated = $request->validate([
            'catatan_admin' => ['required', 'string', 'max:500'],
        ], [
            'catatan_admin.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $berhasil = DB::transaction(function () use ($permintaan, $request, $validated) {
            $terkunci = PermintaanWaktuHard::whereKey($permintaan->id)->lockForUpdate()->first();

            if (! $terkunci || $terkunci->status !== 'menunggu') {
                return false;
            }

            $terkunci->update([
                'status' => 'ditolak',
                'catatan_admin' => $validated['catatan_admin'],
                'diproses_oleh' => $request->user()->nik,
            ]);

            return true;
        });

        if (! $berhasil) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Pengajuan ini sudah diproses sebelumnya.'], 422);
        }

        return response()->json(['pesan' => 'berhasil']);
    }
}
