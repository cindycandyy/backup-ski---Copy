<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanKenalKaryawanRequest;
use App\Models\AtasanKaryawan;
use App\Models\KenalKaryawan;
use App\Models\PenilaiSoftComp;
use App\Models\Setting;
use App\Models\User;
use App\Support\PegawaiLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Admin: CRUD relasi "kenal" antar 2 karyawan -- syarat eligibility penilai Soft Comp saat
 * lintas departemen/direktorat. Sama departemen otomatis eligible, tidak perlu dicatat di sini
 * (lihat KenalKaryawan::kenal()).
 */
class KenalKaryawanController extends Controller
{
    public function index(): View
    {
        return view('master-data.kenal-karyawan.index');
    }

    public function data(): JsonResponse
    {
        $kenalList = KenalKaryawan::orderByDesc('id')->get();
        $nikList = $kenalList->pluck('nik_a')->merge($kenalList->pluck('nik_b'));
        $pegawaiByNik = PegawaiLookup::byNik($nikList);

        $data = $kenalList->map(function (KenalKaryawan $k) use ($pegawaiByNik) {
            $a = $pegawaiByNik->get($k->nik_a);
            $b = $pegawaiByNik->get($k->nik_b);

            return [
                'id' => $k->id,
                'nik_a' => $k->nik_a,
                'nama_a' => $a->nama ?? '-',
                'departemen_a' => $a->departemen ?? '-',
                'nik_b' => $k->nik_b,
                'nama_b' => $b->nama ?? '-',
                'departemen_b' => $b->departemen ?? '-',
            ];
        });

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function getOpsiKaryawan(): JsonResponse
    {
        $karyawan = User::where('aktif', true)->orderBy('nama')->get(['nik', 'nama']);

        return response()->json(['pesan' => 'berhasil', 'karyawan' => $karyawan]);
    }

    /**
     * Daftar karyawan yang eligible jadi penilai untuk $nik (dipakai admin saat assign/ganti
     * penilai Soft Comp -- lihat KenalKaryawan::kenal() utk aturan eligibility-nya).
     */
    public function eligible(string $nik): JsonResponse
    {
        $target = User::where('nik', $nik)->first(['nik', 'nama']);

        if (! $target) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Pegawai tidak ditemukan'], 404);
        }

        $eligible = User::where('aktif', true)
            ->where('nik', '!=', $nik)
            ->orderBy('nama')
            ->get(['nik', 'nama', 'departemen'])
            ->filter(fn (User $u) => KenalKaryawan::kenal($nik, $u->nik))
            ->values();

        return response()->json([
            'pesan' => 'berhasil',
            'nik' => $target->nik,
            'nama' => $target->nama,
            'eligible' => $eligible,
        ]);
    }

    /**
     * Ringkasan lengkap "orang ini bisa/sudah menilai siapa saja", dikelompokkan Atasan /
     * Rekan Departemen / Rekan Lintas Departemen (1 Direktorat), plus penanda mana yang sudah
     * benar-benar jadi assignment aktual di periode aktif (bukan cuma eligible di atas kertas).
     */
    public function ringkasanPenilai(string $nik): JsonResponse
    {
        $target = User::with('departemenRef.direktorat')->where('nik', $nik)->first();

        if (! $target) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Pegawai tidak ditemukan'], 404);
        }

        $periode = (int) Setting::get('periode_aktif', (string) now()->year);

        $nikSudahDiassign = $this->nikSudahDiassign($nik, $periode);

        $atasanNik = AtasanKaryawan::where('karyawan_nik', $nik)->where('periode', $periode)->pluck('atasan_nik');

        $kandidatLain = User::where('aktif', true)
            ->where('akses', '!=', 'admin')
            ->where('nik', '!=', $nik)
            ->orderBy('nama')
            ->get(['nik', 'nama', 'departemen', 'departemen_id']);

        $atasan = [];
        $satuDepartemen = [];
        $lintasDepartemen = [];

        foreach ($kandidatLain as $u) {
            $baris = [
                'nik' => $u->nik,
                'nama' => $u->nama,
                'departemen' => $u->departemen,
                'sudah_diassign' => in_array($u->nik, $nikSudahDiassign, true),
            ];

            if ($atasanNik->contains($u->nik)) {
                $atasan[] = $baris;

                continue;
            }

            if ($u->departemen_id === $target->departemen_id) {
                $satuDepartemen[] = $baris;

                continue;
            }

            if (KenalKaryawan::kenal($nik, $u->nik)) {
                $lintasDepartemen[] = $baris;
            }
        }

        return response()->json([
            'pesan' => 'berhasil',
            'nik' => $target->nik,
            'nama' => $target->nama,
            'departemen' => $target->departemen,
            'direktorat' => $target->departemenRef?->direktorat?->nama,
            'periode' => $periode,
            'atasan' => $atasan,
            'satu_departemen' => $satuDepartemen,
            'lintas_departemen' => $lintasDepartemen,
        ]);
    }

    /**
     * @return array<int, string> daftar NIK yang benar-benar ter-assign jadi PENILAI $nik
     *                            (muncul di salah satu slot penilai_1..8 pada baris
     *                            PenilaiSoftComp milik $nik) di periode aktif -- bukan
     *                            sekadar eligible di atas kertas.
     */
    private function nikSudahDiassign(string $nik, int $periode): array
    {
        $row = PenilaiSoftComp::where('nik', $nik)->where('periode', $periode)->first();

        if (! $row) {
            return [];
        }

        return collect(PenilaiSoftComp::SLOT_KEYS)
            ->map(fn ($key) => $row->{$key})
            ->filter()
            ->values()
            ->all();
    }

    public function store(SimpanKenalKaryawanRequest $request): JsonResponse
    {
        $row = KenalKaryawan::tambah($request->validated()['nik_a'], $request->validated()['nik_b']);

        return response()->json(['pesan' => 'berhasil', 'id' => $row->id]);
    }

    public function destroy(KenalKaryawan $kenalKaryawan): JsonResponse
    {
        $kenalKaryawan->delete();

        return response()->json(['pesan' => 'berhasil']);
    }
}
