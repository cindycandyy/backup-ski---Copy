<?php

namespace App\Http\Controllers;

use App\Models\Departemen;
use App\Models\PenilaiSoftComp;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Status Penilaian Soft Competency -- port bagian MONITOR dari penilaian_admin.php
 * ("Status Penilaian Soft Competency" di sistem lama). Halaman ini read-only.
 *
 * CATATAN PENTING: kolom "Sudah Menilai" saat ini SELALU 0 karena form pengisian nilai
 * Soft Competency memang belum dibangun -- tabel penilaiannya belum ada. Angkanya tidak
 * dikarang supaya tidak terlihat seolah-olah sudah ada penilaian yang masuk. Bagian itu
 * menunggu review aturan outlier Fase 4 (lihat TODO-CODING-LARAVEL.md).
 */
class StatusPenilaianSoftCompController extends Controller
{
    public function index(): View
    {
        return view('soft-comp.status.index', [
            'departemenList' => Departemen::orderBy('nama')->get(),
            'periodeAktif' => (int) Setting::get('periode_aktif', (string) now()->year),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'periode' => ['required', 'digits:4'],
            'departemen_id' => ['nullable', 'integer', 'exists:departemen,id'],
        ], [
            'periode.required' => 'Periode wajib dipilih.',
        ]);

        $periode = (int) $validated['periode'];

        $pegawai = User::with(['departemenRef', 'jabatanRef'])
            ->when(
                $validated['departemen_id'] ?? null,
                fn ($q, $dep) => $q->where('departemen_id', $dep)
            )
            ->orderBy('nama')
            ->get();

        // Ambil semua assignment periode ini sekali, lalu dicocokkan di memori
        // (menghindari query per pegawai).
        $assignment = PenilaiSoftComp::untukPeriode($periode)->get()->keyBy('nik');

        $data = $pegawai->map(function (User $u) use ($assignment) {
            $row = $assignment->get($u->nik);

            $jumlahPenilai = $row
                ? collect(PenilaiSoftComp::SLOT_KEYS)->filter(fn ($k) => ! empty($row->{$k}))->count()
                : 0;

            return [
                'nik' => $u->nik,
                'nama' => $u->nama,
                'jabatan' => $u->jabatanRef->nama ?? $u->jabatan ?? '-',
                'departemen' => $u->departemenRef->nama ?? $u->departemen ?? '-',
                'foto' => $u->foto,
                'jumlah_penilai' => $jumlahPenilai,
                // Selalu 0 sampai modul pengisian nilai dibangun -- lihat docblock kelas.
                'sudah_menilai' => 0,
                'status' => $jumlahPenilai > 0 ? 'siap' : 'belum',
            ];
        });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }
}
