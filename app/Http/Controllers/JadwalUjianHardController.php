<?php

namespace App\Http\Controllers;

use App\Models\SesiUjianHard;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Jadwal pengerjaan ujian Hard Competency -- port setHard.php.
 *
 * Sistem lama menyimpannya di tabel khusus `t_setting_nilai` (mulai_jam, berakhir_jam,
 * jam_awal, jam_akhir) yang isinya cuma 1 baris. Di sini dipakai tabel `settings`
 * yang sudah ada (Setting::get/set) supaya tidak menambah tabel & halaman baru.
 *
 * Ujian terbuka kalau tanggal hari ini ada di rentang tanggal DAN jam sekarang ada di
 * rentang jam harian -- persis aturan hardc.php:41-42 (dua pengecekan terpisah, jadi
 * ujian buka tiap hari pada jam tertentu selama rentang tanggalnya). Logika jadwal
 * (bukan hanya key setting-nya) dipindahkan ke SesiUjianHard::jadwal()/alasanTertutup()
 * supaya dipakai bersama controller karyawan (SesiUjianHardController) tanpa duplikasi.
 */
class JadwalUjianHardController extends Controller
{
    private const KEY_TGL_MULAI = 'hard_tgl_mulai';

    private const KEY_TGL_BERAKHIR = 'hard_tgl_berakhir';

    private const KEY_JAM_AWAL = 'hard_jam_awal';

    private const KEY_JAM_AKHIR = 'hard_jam_akhir';

    private const KEY_DURASI_MENIT = 'hard_durasi_menit';

    public function index(): View
    {
        return view('hard-comp.jadwal.index', [
            'jadwal' => SesiUjianHard::jadwal(),
            'durasiMenit' => SesiUjianHard::durasiMenit(),
            'terbuka' => SesiUjianHard::sedangTerbuka(),
            'alasan' => SesiUjianHard::alasanTertutup(),
            'jumlahSesiAktif' => SesiUjianHard::where('status', 'proses')->count(),
        ]);
    }

    public function simpan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tgl_mulai' => ['required', 'date'],
            'tgl_berakhir' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'jam_awal' => ['required', 'date_format:H:i'],
            'jam_akhir' => ['required', 'date_format:H:i', 'after:jam_awal'],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:180'],
        ], [
            'tgl_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tgl_berakhir.required' => 'Tanggal berakhir wajib diisi.',
            'tgl_berakhir.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
            'jam_awal.required' => 'Jam buka wajib diisi.',
            'jam_akhir.required' => 'Jam tutup wajib diisi.',
            'jam_akhir.after' => 'Jam tutup harus lebih malam dari jam buka.',
            'durasi_menit.required' => 'Durasi per set soal wajib diisi.',
            'durasi_menit.min' => 'Durasi minimal 1 menit.',
            'durasi_menit.max' => 'Durasi maksimal 180 menit.',
        ]);

        Setting::set(self::KEY_TGL_MULAI, $validated['tgl_mulai']);
        Setting::set(self::KEY_TGL_BERAKHIR, $validated['tgl_berakhir']);
        Setting::set(self::KEY_JAM_AWAL, $validated['jam_awal']);
        Setting::set(self::KEY_JAM_AKHIR, $validated['jam_akhir']);
        Setting::set(self::KEY_DURASI_MENIT, (string) $validated['durasi_menit']);

        return response()->json([
            'pesan' => 'berhasil',
            'terbuka' => SesiUjianHard::sedangTerbuka(),
            'alasan' => SesiUjianHard::alasanTertutup(),
            'durasiMenit' => SesiUjianHard::durasiMenit(),
        ]);
    }
}
