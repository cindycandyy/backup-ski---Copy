<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'nik' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('nik', $credentials['nik'])->where('aktif', true)->first();

        if (! $user) {
            return back()->withErrors(['nik' => 'NIK atau password salah.'])->onlyInput('nik');
        }

        // Strategi re-hash bertahap: user hasil migrasi dari pegawai2 lama masih punya
        // password_migrated=false dan hash berupa md5() polos (lihat confirm_login.php lama).
        // Saat login pertama di Laravel, cocokkan dengan md5(), lalu re-hash ke bcrypt.
        if (! $user->password_migrated) {
            if (md5($credentials['password']) !== $user->password) {
                return back()->withErrors(['nik' => 'NIK atau password salah.'])->onlyInput('nik');
            }

            $user->forceFill([
                'password' => Hash::make($credentials['password']),
                'password_migrated' => true,
            ])->save();
        } elseif (! Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors(['nik' => 'NIK atau password salah.'])->onlyInput('nik');
        }

        $request->session()->regenerate();
        Auth::login($user, $request->boolean('remember'));

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
