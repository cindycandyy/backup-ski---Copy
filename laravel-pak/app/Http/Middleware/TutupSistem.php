<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penutupan sistem terjadwal (mis. demo yang akan dimigrasi ke server perusahaan).
 *
 * Diatur dari halaman Setting admin lewat tabel `settings`:
 *   - sistem_ditutup_pada : waktu WIB mulai ditutup (kosong = tidak pernah ditutup, default)
 *   - sistem_ditutup_pesan: keterangan tambahan di halaman tutup (opsional)
 *
 * Setelah waktunya lewat, pengguna non-admin yang login langsung di-logout dan melihat halaman
 * "sistem ditutup". Halaman login tetap bisa dibuka (tamu tidak terpengaruh) dan admin tidak
 * dikunci supaya masih bisa membuka kembali lewat Setting.
 */
class TutupSistem
{
    public function handle(Request $request, Closure $next): Response
    {
        $batas = Setting::get('sistem_ditutup_pada');
        $user = $request->user();

        if (! $batas || ! $user || $user->akses === 'admin' || now()->lt(Carbon::parse($batas, 'Asia/Jakarta'))) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $pesan = Setting::get('sistem_ditutup_pesan');

        if ($request->expectsJson()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Demo sistem ditutup.'.($pesan ? ' '.$pesan : '')], 503);
        }

        return response()->view('sistem-ditutup', ['pesan' => $pesan], 503);
    }
}
