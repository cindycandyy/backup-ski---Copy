<?php

namespace App\Http\Controllers;

use App\Models\PermintaanWaktuHard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sisi karyawan: ajukan & lihat status pengajuan sendiri utk jam ujian Hard Comp di luar
 * jadwal normal. Approve/reject-nya di sisi admin, lihat
 * App\Http\Controllers\Admin\PermintaanWaktuHardAdminController.
 */
class PermintaanWaktuHardController extends Controller
{
    public function ajukan(Request $request): JsonResponse
    {
        $nik = $request->user()->nik;

        $validated = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'alasan' => ['required', 'string', 'max:500'],
        ], [
            'tanggal.after_or_equal' => 'Tanggal yang diajukan tidak boleh sudah lewat.',
            'jam_selesai.after' => 'Jam selesai harus lebih malam dari jam mulai.',
            'alasan.required' => 'Alasan pengajuan wajib diisi.',
        ]);

        $sudahAda = PermintaanWaktuHard::where('nik', $nik)
            ->where('tanggal', $validated['tanggal'])
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->exists();

        if ($sudahAda) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Anda sudah punya pengajuan aktif utk tanggal ini.'], 422);
        }

        // Unik per nik+tanggal: pengajuan yang sebelumnya ditolak dibuka lagi (bukan insert baru, supaya tidak 500).
        $permintaan = PermintaanWaktuHard::firstOrNew(['nik' => $nik, 'tanggal' => $validated['tanggal']]);
        $permintaan->forceFill([
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
            'alasan' => $validated['alasan'],
            'status' => 'menunggu',
            'catatan_admin' => null,
            'diproses_oleh' => null,
        ])->save();

        return response()->json(['pesan' => 'berhasil', 'id' => $permintaan->id]);
    }

    /** Daftar pengajuan milik karyawan login, terbaru dulu. */
    public function punyaKu(Request $request): JsonResponse
    {
        $data = PermintaanWaktuHard::where('nik', $request->user()->nik)
            ->orderByDesc('id')
            ->get(['id', 'tanggal', 'jam_mulai', 'jam_selesai', 'alasan', 'status', 'catatan_admin'])
            ->map(fn (PermintaanWaktuHard $p) => [
                'id' => $p->id,
                'tanggal' => $p->tanggal->toDateString(),
                'jam_mulai' => $p->jam_mulai,
                'jam_selesai' => $p->jam_selesai,
                'alasan' => $p->alasan,
                'status' => $p->status,
                'catatan_admin' => $p->catatan_admin,
            ]);

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }
}
