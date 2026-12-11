<?php

namespace App\Http\Controllers;

use App\Models\JustifikasiDibuka;
use App\Models\Setting;
use App\Models\User;
use App\Services\NilaiPakCalculator;
use App\Services\PenyesuaianPakService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman & API Justifikasi Nilai PAK untuk SVP (staf di departemennya) dan Direksi
 * (SVP & VP seluruh perusahaan), masing-masing hanya bila dibuka admin untuk periode terkait.
 */
class JustifikasiSvpController extends Controller
{
    public function __construct(
        private readonly NilaiPakCalculator $calculator,
        private readonly PenyesuaianPakService $penyesuaianService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->adalahSvp(), 403, 'Halaman ini hanya untuk akun SVP.');

        $daftarPeriode = $this->daftarPeriodeTerbuka(JustifikasiDibuka::JENIS_STAF, (string) $user->nik);

        return view('justifikasi.index', [
            'mode' => JustifikasiDibuka::JENIS_STAF,
            'daftarPeriode' => $daftarPeriode,
            'periodeTerpilih' => $this->pilihPeriode($daftarPeriode, $request->query('periode')),
            'svp' => $user,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->adalahSvp(), 403, 'Anda tidak memiliki akses ke data justifikasi.');

        $periode = $this->resolvePeriodeTerbuka($request, JustifikasiDibuka::JENIS_STAF, (string) $user->nik);

        $bawahan = empty($user->departemen)
            ? collect()
            : $this->calculator->rekapSemuaKaryawan(
                $periode,
                $user->departemen,
                fn (User $u) => ! $u->adalahPimpinan()
            );

        return response()->json([
            'pesan' => 'berhasil',
            'periode' => $periode,
            'svp' => [
                'nik' => $user->nik,
                'nama' => $user->nama,
                'jabatan' => $user->jabatan,
                'departemen' => $user->departemen,
            ],
            'data' => $bawahan,
        ]);
    }

    public function simpan(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->adalahSvp(), 403, 'Anda tidak memiliki akses untuk menyimpan justifikasi.');
        abort_if(empty($user->departemen), 403, 'Departemen akun SVP belum diatur.');

        $this->pastikanPeriodeTerbuka($request->input('periode'), JustifikasiDibuka::JENIS_STAF, (string) $user->nik);

        $niks = $this->ekstrakNiks($request->input('data'));
        if ($niks !== []) {
            $karyawanDep = User::whereIn('nik', $niks)
                ->where('aktif', true)
                ->where('akses', '!=', 'admin')
                ->where('departemen', $user->departemen)
                ->get(['nik', 'jabatan'])
                ->keyBy('nik');

            foreach ($niks as $nik) {
                $k = $karyawanDep->get($nik);
                if (! $k || $k->adalahPimpinan()) {
                    abort(403, 'Anda hanya dapat menyesuaikan nilai staf (non-SVP/VP) di departemen Anda.');
                }
            }
        }

        return $this->simpanPenyesuaian($request, (string) $user->nik);
    }

    public function indexDireksi(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->adalahDireksi(), 403, 'Halaman ini hanya untuk akun Direksi.');

        $daftarPeriode = $this->daftarPeriodeTerbuka(
            JustifikasiDibuka::JENIS_PIMPINAN,
            JustifikasiDibuka::NIK_PIMPINAN
        );

        return view('justifikasi.index', [
            'mode' => JustifikasiDibuka::JENIS_PIMPINAN,
            'daftarPeriode' => $daftarPeriode,
            'periodeTerpilih' => $this->pilihPeriode($daftarPeriode, $request->query('periode')),
            'periodeAktif' => (int) Setting::get('periode_aktif', (string) now()->year),
            'svp' => null,
        ]);
    }

    public function sebaranDireksi(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->hasRole('admin') || $user->adalahDireksi()),
            403,
            'Anda tidak memiliki akses ke data sebaran kategori.'
        );

        $periodeParam = $request->query('periode');
        $periode = ($periodeParam !== null && $periodeParam !== '' && is_numeric($periodeParam))
            ? (int) $periodeParam
            : (int) Setting::get('periode_aktif', (string) now()->year);

        $sebaran = $this->calculator->sebaranKategori($periode);

        return response()->json([
            'pesan' => 'berhasil',
            'periode' => $periode,
            'perusahaan' => $sebaran['perusahaan'],
            'departemen' => (object) $sebaran['departemen'],
        ]);
    }

    public function dataDireksi(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->adalahDireksi(), 403, 'Anda tidak memiliki akses ke data justifikasi SVP & VP.');

        $periode = $this->resolvePeriodeTerbuka(
            $request,
            JustifikasiDibuka::JENIS_PIMPINAN,
            JustifikasiDibuka::NIK_PIMPINAN
        );

        $pimpinan = $this->calculator->rekapSemuaKaryawan(
            $periode,
            null,
            fn (User $u) => $u->adalahPimpinan()
        );

        return response()->json([
            'pesan' => 'berhasil',
            'periode' => $periode,
            'data' => $pimpinan,
        ]);
    }

    public function simpanDireksi(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->adalahDireksi(), 403, 'Anda tidak memiliki akses untuk menyimpan justifikasi SVP & VP.');

        $this->pastikanPeriodeTerbuka(
            $request->input('periode'),
            JustifikasiDibuka::JENIS_PIMPINAN,
            JustifikasiDibuka::NIK_PIMPINAN
        );

        $niks = $this->ekstrakNiks($request->input('data'));
        if ($niks !== []) {
            $pimpinan = User::whereIn('nik', $niks)
                ->where('aktif', true)
                ->where('akses', '!=', 'admin')
                ->get(['nik', 'jabatan'])
                ->keyBy('nik');

            foreach ($niks as $nik) {
                $k = $pimpinan->get($nik);
                if (! $k || ! $k->adalahPimpinan()) {
                    abort(403, 'Direksi hanya dapat menyesuaikan nilai SVP dan VP aktif.');
                }
            }
        }

        return $this->simpanPenyesuaian($request, (string) $user->nik);
    }

    /** @return list<int> */
    private function daftarPeriodeTerbuka(string $jenis, string $nikSvp): array
    {
        return JustifikasiDibuka::where('jenis', $jenis)
            ->where('nik_svp', $nikSvp)
            ->orderByDesc('periode')
            ->pluck('periode')
            ->map(fn ($p) => (int) $p)
            ->values()
            ->all();
    }

    /** @param list<int> $daftarPeriode */
    private function pilihPeriode(array $daftarPeriode, mixed $diminta): ?int
    {
        if ($daftarPeriode === []) {
            return null;
        }

        return ($diminta !== null && in_array((int) $diminta, $daftarPeriode, true))
            ? (int) $diminta
            : $daftarPeriode[0];
    }

    private function resolvePeriodeTerbuka(Request $request, string $jenis, string $nikSvp): int
    {
        $periodeParam = $request->query('periode');
        if ($periodeParam !== null && $periodeParam !== '') {
            $periode = (int) $periodeParam;
        } else {
            $terbaru = JustifikasiDibuka::where('jenis', $jenis)
                ->where('nik_svp', $nikSvp)
                ->orderByDesc('periode')
                ->value('periode');
            abort_if($terbaru === null, 403, 'Belum ada tugas justifikasi yang dibuka oleh admin.');
            $periode = (int) $terbaru;
        }

        $this->pastikanPeriodeTerbuka($periode, $jenis, $nikSvp);

        return $periode;
    }

    private function pastikanPeriodeTerbuka(mixed $periodeRaw, string $jenis, string $nikSvp): void
    {
        $periode = is_numeric($periodeRaw) ? (int) $periodeRaw : 0;
        $dibuka = $periode > 0 && JustifikasiDibuka::where('jenis', $jenis)
            ->where('nik_svp', $nikSvp)
            ->where('periode', $periode)
            ->exists();
        abort_unless($dibuka, 403, 'Tugas justifikasi untuk periode ini belum dibuka oleh admin.');
    }

    /** @return list<string> */
    private function ekstrakNiks(mixed $items): array
    {
        if (! is_array($items) || $items === []) {
            return [];
        }

        return collect($items)
            ->map(fn ($item) => is_array($item) ? (string) ($item['nik'] ?? '') : '')
            ->filter(fn (string $nik) => $nik !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function simpanPenyesuaian(Request $request, string $diubahOleh): JsonResponse
    {
        $hasil = $this->penyesuaianService->simpan($request->all(), $diubahOleh);

        if (! $hasil['ok']) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => $hasil['error'],
                'errors' => $hasil['errors'],
            ], 422);
        }

        return response()->json(['pesan' => 'berhasil']);
    }
}
