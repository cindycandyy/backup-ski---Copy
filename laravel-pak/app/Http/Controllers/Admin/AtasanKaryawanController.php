<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanAtasanKaryawanRequest;
use App\Models\AtasanKaryawan;
use App\Models\User;
use App\Support\PegawaiLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin: CRUD assignment atasan->karyawan per periode. Pola sama persis MenilaiSkiController. */
class AtasanKaryawanController extends Controller
{
    public function index(): View
    {
        return view('master-data.atasan-karyawan.index');
    }

    public function data(): JsonResponse
    {
        $assignmentList = AtasanKaryawan::orderByDesc('periode')->orderBy('id')->get();
        $nikList = $assignmentList->pluck('atasan_nik')->merge($assignmentList->pluck('karyawan_nik'));
        $pegawaiByNik = PegawaiLookup::byNik($nikList);

        $data = $assignmentList->map(function (AtasanKaryawan $a) use ($pegawaiByNik) {
            $atasan = $pegawaiByNik->get($a->atasan_nik);
            $karyawan = $pegawaiByNik->get($a->karyawan_nik);

            return [
                'id' => $a->id,
                'periode' => $a->periode,
                'atasan_nik' => $a->atasan_nik,
                'atasan_nama' => $atasan->nama ?? '-',
                'karyawan_nik' => $a->karyawan_nik,
                'karyawan_nama' => $karyawan->nama ?? '-',
                'departemen' => $karyawan->departemen ?? '-',
            ];
        });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function getOpsiAtasan(): JsonResponse
    {
        // Dropdown "karyawan" (sisi yang DINILAI) HARUS tetap mencakup akses='atasan' --
        // struktur organisasi berjenjang: seorang atasan (mis. SVP) bisa jadi karyawan dari
        // atasan yang lebih tinggi (mis. Direktur). Kalau difilter hanya akses='user',
        // atasan yang juga anak buah orang lain hilang dari opsi ini & tidak bisa lagi
        // di-assign/diedit sebagai karyawan lewat dropdown (lihat kasus akses='atasan'
        // yang sempat memutus akses fitur individu juga -- pola bug yang sama).
        $atasan = User::where('akses', 'atasan')->where('aktif', true)->orderBy('nama')->get(['nik', 'nama']);
        $karyawan = User::whereIn('akses', ['user', 'atasan'])->where('aktif', true)->orderBy('nama')->get(['nik', 'nama']);

        return response()->json([
            'pesan' => 'berhasil',
            'atasan' => $atasan,
            'karyawan' => $karyawan,
        ]);
    }

    public function store(SimpanAtasanKaryawanRequest $request): JsonResponse
    {
        $row = AtasanKaryawan::create($request->validated());
        $this->sinkronkanAksesAtasan($row->atasan_nik);

        return response()->json(['pesan' => 'berhasil', 'id' => $row->id]);
    }

    public function update(SimpanAtasanKaryawanRequest $request, AtasanKaryawan $atasanKaryawan): JsonResponse
    {
        $atasanKaryawan->update($request->validated());
        $this->sinkronkanAksesAtasan($atasanKaryawan->atasan_nik);

        return response()->json(['pesan' => 'berhasil', 'id' => $atasanKaryawan->id]);
    }

    /**
     * Siapa pun yang diassign jadi atasan_nik otomatis naik akses ke 'atasan', supaya card
     * "Persetujuan KPI Rekan Kerja" di dashboard & akses menu approve langsung aktif tanpa
     * admin harus ubah manual lewat Data Pegawai (lihat kasus T434800: sudah jadi atasan
     * struktural tapi akses masih 'user', approval-nya jadi tidak kelihatan di dashboard).
     */
    private function sinkronkanAksesAtasan(string $atasanNik): void
    {
        User::where('nik', $atasanNik)->where('akses', 'user')->update(['akses' => 'atasan']);
    }

    public function destroy(Request $request, AtasanKaryawan $atasanKaryawan): JsonResponse
    {
        $atasanKaryawan->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
