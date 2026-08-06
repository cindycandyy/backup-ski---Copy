<?php

namespace App\Http\Controllers;

use App\Models\Departemen;
use App\Models\HasilPenilaianSki;
use App\Models\PenilaianDetailSki;
use App\Models\PenilaianSki;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Reset (bulk delete) data penilaian KPI SoftComp untuk periode/departemen/pegawai tertentu.
 * Aksi destruktif tanpa undo -- wajib konfirmasi eksplisit dari client (lihat `dikonfirmasi`
 * di rules()) sebelum baris di penilaian_ski/penilaian_detail_ski/hasil_penilaian_ski dihapus.
 * Scope pertama HANYA utk KPI SoftComp -- Hard/Soft Competency belum ada datanya.
 */
class ResetPenilaianController extends Controller
{
    public function index(): View
    {
        return view('master-data.reset', [
            'departemenList' => Departemen::orderBy('nama')->get(),
        ]);
    }

    /**
     * Pratinjau jumlah baris yang akan terhapus, dipakai panel "Data yang Akan Terhapus"
     * di halaman Reset. Sengaja memakai query builder yang SAMA PERSIS dengan reset()
     * (lihat queryPenilaian()) -- kalau logikanya berbeda, angka yang ditampilkan bisa
     * berbohong pada aksi yang tidak bisa dibatalkan.
     */
    public function pratinjau(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'periode' => ['required', 'digits:4'],
            'departemen_id' => ['nullable', 'integer', 'exists:departemen,id'],
            'nik' => ['nullable', 'string', 'max:20'],
        ]);

        return response()->json([
            'pesan' => 'berhasil',
            'jumlah' => $this->queryPenilaian($validated)->count(),
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'periode' => ['required', 'digits:4'],
            'departemen_id' => ['nullable', 'integer', 'exists:departemen,id'],
            'nik' => ['nullable', 'string', 'max:20'],
            'dikonfirmasi' => ['required', 'accepted'],
        ], [
            'dikonfirmasi.accepted' => 'Konfirmasi reset harus dicentang terlebih dahulu.',
        ]);

        $filterPegawaiAktif = $this->filterPegawaiAktif($validated);
        $nikList = $this->nikList($validated);

        $jumlahTerhapus = DB::transaction(function () use ($validated, $nikList, $filterPegawaiAktif) {
            $query = $this->queryPenilaian($validated);

            $idPenilaianList = (clone $query)->pluck('idpenilaian');
            $jumlah = $idPenilaianList->count();

            if ($jumlah === 0) {
                return 0;
            }

            PenilaianDetailSki::whereIn('penilaian_ski_id', $idPenilaianList)->delete();

            HasilPenilaianSki::where('periode', $validated['periode'])
                ->when($filterPegawaiAktif, fn ($q) => $q->whereIn('nik', $nikList))
                ->delete();

            $query->delete();

            return $jumlah;
        });

        return response()->json(['pesan' => 'berhasil', 'jumlah_terhapus' => $jumlahTerhapus]);
    }

    /**
     * Query baris penilaian yang tercakup filter -- SATU-SATUNYA tempat scope reset
     * didefinisikan, dipakai bersama oleh pratinjau() dan reset() supaya angka yang
     * ditampilkan ke user dijamin sama dengan yang benar-benar dihapus.
     *
     * @param  array<string, mixed>  $validated
     */
    private function queryPenilaian(array $validated): Builder
    {
        return PenilaianSki::where('periode', $validated['periode'])
            ->when(
                $this->filterPegawaiAktif($validated),
                fn ($q) => $q->whereIn('nik', $this->nikList($validated))
            );
    }

    /**
     * Filter NIK/departemen HANYA diterapkan (jadi whereIn) kalau salah satunya diisi.
     * Kalau keduanya kosong, memang berarti "semua pegawai" (scope periode saja).
     * Kalau salah satu diisi tapi tidak match pegawai manapun, nikList HARUS tetap
     * dianggap "filter aktif tapi kosong" (whereIn([]), match nol baris) -- BUKAN
     * "tidak ada filter" (yang salah akan menghapus SEMUA pegawai di periode itu).
     *
     * @param  array<string, mixed>  $validated
     */
    private function filterPegawaiAktif(array $validated): bool
    {
        return ! empty($validated['departemen_id']) || ! empty($validated['nik']);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function nikList(array $validated)
    {
        return User::query()
            ->when($validated['departemen_id'] ?? null, fn ($q, $dep) => $q->where('departemen_id', $dep))
            ->when($validated['nik'] ?? null, fn ($q, $nik) => $q->where('nik', $nik))
            ->pluck('nik');
    }
}
