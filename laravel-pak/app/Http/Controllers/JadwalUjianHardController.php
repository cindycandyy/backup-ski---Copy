<?php

namespace App\Http\Controllers;

use App\Models\SesiUjianHard;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
 * ujian buka tiap hari pada jam tertentu selama rentang tanggalnya).
 */
class JadwalUjianHardController extends Controller
{
    private const KEY_TGL_MULAI = 'hard_tgl_mulai';

    private const KEY_TGL_BERAKHIR = 'hard_tgl_berakhir';

    private const KEY_JAM_AWAL = 'hard_jam_awal';

    private const KEY_JAM_AKHIR = 'hard_jam_akhir';

    public function index(): View
    {
        $jadwal = $this->jadwal();

        return view('hard-comp.jadwal.index', [
            'jadwal' => $jadwal,
            'terbuka' => $this->sedangTerbuka($jadwal),
            'alasan' => $this->alasanTertutup($jadwal),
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
        ], [
            'tgl_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tgl_berakhir.required' => 'Tanggal berakhir wajib diisi.',
            'tgl_berakhir.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
            'jam_awal.required' => 'Jam buka wajib diisi.',
            'jam_akhir.required' => 'Jam tutup wajib diisi.',
            'jam_akhir.after' => 'Jam tutup harus lebih malam dari jam buka.',
        ]);

        Setting::set(self::KEY_TGL_MULAI, $validated['tgl_mulai']);
        Setting::set(self::KEY_TGL_BERAKHIR, $validated['tgl_berakhir']);
        Setting::set(self::KEY_JAM_AWAL, $validated['jam_awal']);
        Setting::set(self::KEY_JAM_AKHIR, $validated['jam_akhir']);

        $jadwal = $this->jadwal();

        return response()->json([
            'pesan' => 'berhasil',
            'terbuka' => $this->sedangTerbuka($jadwal),
            'alasan' => $this->alasanTertutup($jadwal),
        ]);
    }

    /**
     * @return array{tgl_mulai: string, tgl_berakhir: string, jam_awal: string, jam_akhir: string}
     */
    private function jadwal(): array
    {
        return [
            'tgl_mulai' => Setting::get(self::KEY_TGL_MULAI, now()->toDateString()),
            'tgl_berakhir' => Setting::get(self::KEY_TGL_BERAKHIR, now()->toDateString()),
            'jam_awal' => Setting::get(self::KEY_JAM_AWAL, '08:00'),
            'jam_akhir' => Setting::get(self::KEY_JAM_AKHIR, '16:00'),
        ];
    }

    /**
     * @param  array{tgl_mulai: string, tgl_berakhir: string, jam_awal: string, jam_akhir: string}  $jadwal
     */
    private function sedangTerbuka(array $jadwal): bool
    {
        return $this->alasanTertutup($jadwal) === null;
    }

    /**
     * Alasan ujian tertutup, atau null kalau sedang terbuka. Dipisah dari sedangTerbuka()
     * supaya halaman bisa menjelaskan KENAPA tertutup, bukan cuma buka/tutup.
     *
     * @param  array{tgl_mulai: string, tgl_berakhir: string, jam_awal: string, jam_akhir: string}  $jadwal
     */
    private function alasanTertutup(array $jadwal): ?string
    {
        $hariIni = now()->toDateString();

        if ($hariIni < $jadwal['tgl_mulai']) {
            return 'Belum masuk tanggal mulai ('.Carbon::parse($jadwal['tgl_mulai'])->translatedFormat('d F Y').').';
        }

        if ($hariIni > $jadwal['tgl_berakhir']) {
            return 'Sudah lewat tanggal berakhir ('.Carbon::parse($jadwal['tgl_berakhir'])->translatedFormat('d F Y').').';
        }

        $jamSekarang = now()->format('H:i');

        if ($jamSekarang < $jadwal['jam_awal'] || $jamSekarang > $jadwal['jam_akhir']) {
            return 'Di luar jam pengerjaan ('.$jadwal['jam_awal'].' - '.$jadwal['jam_akhir'].').';
        }

        return null;
    }
}
