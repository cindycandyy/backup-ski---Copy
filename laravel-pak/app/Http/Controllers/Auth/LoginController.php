<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        // NIK di DB selalu huruf besar; samakan input (tp16315, Tp16315, spasi) supaya tidak bergantung collation DB/HP.
        $request->merge(['nik' => strtoupper(trim((string) $request->input('nik')))]);

        $credentials = $request->validate([
            'nik' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('nik', $credentials['nik'])->where('aktif', true)->first();

        if (! $user) {
            $this->logGagal($request, $credentials['nik'], 'NIK tidak ditemukan/nonaktif');

            return back()->withErrors(['nik' => 'NIK atau password salah.'])->onlyInput('nik');
        }

        // Strategi re-hash bertahap: user hasil migrasi dari pegawai2 lama masih punya
        // password_migrated=false dan hash berupa md5() polos (lihat confirm_login.php lama).
        // Saat login pertama di Laravel, cocokkan dengan md5(), lalu re-hash ke bcrypt.
        if (! $user->password_migrated) {
            if (md5($credentials['password']) !== $user->password) {
                $this->logGagal($request, $credentials['nik'], 'password salah (md5 lama)');

                return back()->withErrors(['nik' => 'NIK atau password salah.'])->onlyInput('nik');
            }

            $user->forceFill([
                'password' => Hash::make($credentials['password']),
                'password_migrated' => true,
            ])->save();
        } elseif (! Hash::check($credentials['password'], $user->password)) {
            $this->logGagal($request, $credentials['nik'], 'password salah (bcrypt)');

            return back()->withErrors(['nik' => 'NIK atau password salah.'])->onlyInput('nik');
        }

        $request->session()->regenerate();
        Auth::login($user, $request->boolean('remember'));

        Log::info('Login berhasil', ['nik' => $user->nik, 'ip' => $request->ip()]);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function logGagal(Request $request, string $nik, string $alasan): void
    {
        Log::warning('Login gagal', ['nik' => $nik, 'ip' => $request->ip(), 'alasan' => $alasan]);
    }
}
