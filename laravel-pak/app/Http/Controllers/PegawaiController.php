<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanPegawaiRequest;
use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PegawaiController extends Controller
{
    public function index(): View
    {
        return view('master-data.pegawai', [
            'departemenList' => Departemen::orderBy('nama')->get(),
            'jabatanList' => Jabatan::with('departemen')->orderBy('departemen_id')->orderBy('urutan')->get(),
        ]);
    }

    public function data(): JsonResponse
    {
        $data = User::with(['departemenRef', 'jabatanRef'])
            ->orderBy('nama')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'nik' => $u->nik,
                'nama' => $u->nama,
                'foto' => $u->foto,
                'jabatan_id' => $u->jabatan_id,
                'jabatan' => $u->jabatanRef->nama ?? $u->jabatan ?? 'Belum diatur',
                'departemen_id' => $u->departemen_id,
                'departemen' => $u->departemenRef->nama ?? $u->departemen ?? 'Belum diatur',
                'akses' => $u->akses,
                'aktif' => $u->aktif,
            ]);

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function store(SimpanPegawaiRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $fotoFile = $request->file('foto');
        if ($fotoFile !== null && ! $fotoFile->isValid()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Ukuran foto terlalu besar atau upload gagal, maksimum 5MB.'], 422);
        }

        $jabatan = Jabatan::find($validated['jabatan_id']);

        $user = User::create([
            'nik' => $validated['nik'],
            'nama' => $validated['nama'],
            'departemen_id' => $validated['departemen_id'],
            'jabatan_id' => $validated['jabatan_id'],
            'departemen' => $jabatan?->departemen?->nama,
            'jabatan' => $jabatan?->nama,
            'iddep' => $validated['departemen_id'],
            'akses' => $validated['akses'],
            'password' => Hash::make($validated['password']),
            'password_migrated' => true,
            'aktif' => true,
        ]);

        if ($request->hasFile('foto')) {
            $namaFile = $user->nik.'_'.now()->timestamp.'.'.$fotoFile->getClientOriginalExtension();
            $fotoFile->storeAs('fotoProfil', $namaFile, 'public');
            $user->update(['foto' => $namaFile]);
        }

        return response()->json(['pesan' => 'berhasil', 'id' => $user->id]);
    }

    public function update(SimpanPegawaiRequest $request, User $pegawai): JsonResponse
    {
        $validated = $request->validated();

        $fotoFile = $request->file('foto');
        if ($fotoFile !== null && ! $fotoFile->isValid()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Ukuran foto terlalu besar atau upload gagal, maksimum 5MB.'], 422);
        }

        $jabatan = Jabatan::find($validated['jabatan_id']);

        $pegawai->nik = $validated['nik'];
        $pegawai->nama = $validated['nama'];
        $pegawai->departemen_id = $validated['departemen_id'];
        $pegawai->jabatan_id = $validated['jabatan_id'];
        $pegawai->departemen = $jabatan?->departemen?->nama;
        $pegawai->jabatan = $jabatan?->nama;
        $pegawai->iddep = $validated['departemen_id'];
        $pegawai->akses = $validated['akses'];

        if (! empty($validated['password'])) {
            $pegawai->password = Hash::make($validated['password']);
            $pegawai->password_migrated = true;
        }

        if ($request->hasFile('foto')) {
            if ($pegawai->foto) {
                Storage::disk('public')->delete('fotoProfil/'.$pegawai->foto);
            }

            $namaFile = $pegawai->nik.'_'.now()->timestamp.'.'.$fotoFile->getClientOriginalExtension();
            $fotoFile->storeAs('fotoProfil', $namaFile, 'public');
            $pegawai->foto = $namaFile;
        }

        $pegawai->save();

        return response()->json(['pesan' => 'berhasil', 'id' => $pegawai->id]);
    }

    /** Reset password pegawai oleh admin -- alur "lupa password" karena login pakai NIK, tidak ada email. */
    public function resetPassword(Request $request, User $pegawai): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $pegawai->password = Hash::make($validated['password']);
        $pegawai->password_migrated = true;
        $pegawai->save();

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Hapus foto profil pegawai saja (tanpa menghapus akunnya) -- dipakai admin dari tabel/modal Kelola Pengguna. */
    public function destroyFoto(User $pegawai): JsonResponse
    {
        if (! $pegawai->foto) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Pegawai ini tidak punya foto profil.'], 422);
        }

        Storage::disk('public')->delete('fotoProfil/'.$pegawai->foto);
        $pegawai->update(['foto' => null]);

        return response()->json(['pesan' => 'berhasil']);
    }

    public function destroy(Request $request, User $pegawai): JsonResponse
    {
        if ($pegawai->id === $request->user()->id) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Anda tidak dapat menghapus akun Anda sendiri.'], 422);
        }

        if ($pegawai->foto) {
            Storage::disk('public')->delete('fotoProfil/'.$pegawai->foto);
        }

        $pegawai->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
