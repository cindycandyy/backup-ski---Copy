<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanJabatanRequest;
use App\Models\Departemen;
use App\Models\Jabatan;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class JabatanController extends Controller
{
    public function index(): View
    {
        return view('master-data.jabatan', [
            'departemenList' => Departemen::orderBy('nama')->get(),
        ]);
    }

    public function data(): JsonResponse
    {
        $data = Jabatan::with('departemen')
            ->orderBy('departemen_id')
            ->orderBy('urutan')
            ->get()
            ->map(fn (Jabatan $j) => [
                'id' => $j->id,
                'departemen_id' => $j->departemen_id,
                'departemen' => $j->departemen->nama,
                'kode' => $j->kode,
                'nama' => $j->nama,
                'urutan' => $j->urutan,
            ]);

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function store(SimpanJabatanRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $departemenId = $this->resolveDepartemenId($validated);

        if ($this->kodeSudahAda($departemenId, $validated['kode'])) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Kode jabatan sudah dipakai di departemen ini.'], 422);
        }

        $jabatan = Jabatan::create([
            'departemen_id' => $departemenId,
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'urutan' => $validated['urutan'],
        ]);

        return response()->json(['pesan' => 'berhasil', 'id' => $jabatan->id]);
    }

    public function update(SimpanJabatanRequest $request, Jabatan $jabatan): JsonResponse
    {
        $validated = $request->validated();
        $departemenId = $this->resolveDepartemenId($validated);

        if ($this->kodeSudahAda($departemenId, $validated['kode'], $jabatan->id)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Kode jabatan sudah dipakai di departemen ini.'], 422);
        }

        $jabatan->update([
            'departemen_id' => $departemenId,
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'urutan' => $validated['urutan'],
        ]);

        return response()->json(['pesan' => 'berhasil', 'id' => $jabatan->id]);
    }

    public function destroy(Jabatan $jabatan): JsonResponse
    {
        if ($jabatan->pegawai()->exists()) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Jabatan ini masih dipakai oleh pegawai, tidak dapat dihapus.'], 422);
        }

        $jabatan->delete();

        return response()->json(['pesan' => 'berhasil']);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveDepartemenId(array $validated): int
    {
        if (! empty($validated['departemen_baru'])) {
            return Departemen::create(['nama' => $validated['departemen_baru']])->id;
        }

        return (int) $validated['departemen_id'];
    }

    private function kodeSudahAda(int $departemenId, string $kode, ?int $kecualiId = null): bool
    {
        return Jabatan::where('departemen_id', $departemenId)
            ->where('kode', $kode)
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId))
            ->exists();
    }
}
