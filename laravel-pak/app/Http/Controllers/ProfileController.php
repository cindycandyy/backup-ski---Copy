<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->nama = $validated['nama'];

        // request->file() bisa berisi UploadedFile yang TIDAK valid (mis. ukuran melebihi
        // upload_max_filesize/post_max_size di php.ini) -- PHP menolaknya sebelum sempat
        // divalidasi Laravel, dan hasFile() akan diam-diam bernilai false. Dicek eksplisit
        // di sini supaya user dapat pesan jelas, bukan form yang "gagal" tanpa keterangan.
        $fotoFile = $request->file('foto');
        if ($fotoFile !== null && ! $fotoFile->isValid()) {
            return back()->withErrors(['foto' => 'Ukuran file terlalu besar atau upload gagal, maksimum 5MB.'])->withInput();
        }

        if ($request->hasFile('foto')) {
            if ($user->foto) {
                Storage::disk('public')->delete('fotoProfil/'.$user->foto);
            }

            $namaFile = $user->nik.'_'.now()->timestamp.'.'.$fotoFile->getClientOriginalExtension();
            $fotoFile->storeAs('fotoProfil', $namaFile, 'public');
            $user->foto = $namaFile;
        }

        if (! empty($validated['password_baru'])) {
            if (! Hash::check($validated['password_lama'], $user->password)) {
                return back()->withErrors(['password_lama' => 'Password lama tidak sesuai.'])->withInput();
            }

            $user->password = Hash::make($validated['password_baru']);
            $user->password_migrated = true;
        }

        $user->save();

        return back()->with('status', 'Profil berhasil diperbarui.');
    }
}
