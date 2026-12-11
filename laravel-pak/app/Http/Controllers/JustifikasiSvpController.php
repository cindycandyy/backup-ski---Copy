<?php

namespace App\Http\Controllers;

use App\Models\JustifikasiDibuka;
use App\Models\Setting;
use App\Models\User;
use App\Services\NilaiPakCalculator;
use App\Services\PenyesuaianPakService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

        $daftarTugas = $this->daftarTugasTerbuka(JustifikasiDibuka::JENIS_STAF, (string) $user->nik);
        $daftarPeriode = $daftarTugas->pluck('periode')->map(fn ($p) => (int) $p)->values()->all();
        $periodeTerpilih = $this->pilihPeriode($daftarTugas, $request->query('periode'));
        $tugasTerpilih = $periodeTerpilih !== null
            ? $daftarTugas->firstWhere('periode', $periodeTerpilih)
            : null;

        return view('justifikasi.index', [
            'mode' => JustifikasiDibuka::JENIS_STAF,
            'daftarPeriode' => $daftarPeriode,
            'periodeTerpilih' => $periodeTerpilih,
            'selesaiInfoTerpilih' => $tugasTerpilih?->infoSelesai(),
            'svp' => $user,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->adalahSvp(), 403, 'Anda tidak memiliki akses ke data justifikasi.');

        $tugas = $this->resolveTugasTerbuka($request, JustifikasiDibuka::JENIS_STAF, (string) $user->nik);
        $periode = $tugas->periode;

        $bawahan = empty($user->departemen)
            ? collect()
            : $this->calculator->rekapSemuaKaryawan(
                $periode,
                $user->departemen,
                fn (User $u) => ! $u->adalahPimpinan()
            );

        $selesai = $tugas->sudahSelesai();

        return response()->json([
            'pesan' => 'berhasil',
            'periode' => $periode,
            'selesai' => $selesai,
            'read_only' => $selesai,
            'selesai_info' => $tugas->infoSelesai(),
            'masih_ada_pending' => $this->masihAdaPending(JustifikasiDibuka::JENIS_STAF, (string) $user->nik),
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

        $tugas = $this->cariTugasTerbuka($request->input('periode'), JustifikasiDibuka::JENIS_STAF, (string) $user->nik);
        if ($tugas->sudahSelesai()) {
            return $this->responSudahSelesai($tugas->periode);
        }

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

        return $this->simpanPenyesuaianDanSelesaikan($request, $tugas, $user);
    }

    public function indexDireksi(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->adalahDireksi(), 403, 'Halaman ini hanya untuk akun Direksi.');

        $daftarTugas = $this->daftarTugasTerbuka(
            JustifikasiDibuka::JENIS_PIMPINAN,
            JustifikasiDibuka::NIK_PIMPINAN
        );
        $daftarPeriode = $daftarTugas->pluck('periode')->map(fn ($p) => (int) $p)->values()->all();
        $periodeTerpilih = $this->pilihPeriode($daftarTugas, $request->query('periode'));
        $tugasTerpilih = $periodeTerpilih !== null
            ? $daftarTugas->firstWhere('periode', $periodeTerpilih)
            : null;

        return view('justifikasi.index', [
            'mode' => JustifikasiDibuka::JENIS_PIMPINAN,
            'daftarPeriode' => $daftarPeriode,
            'periodeTerpilih' => $periodeTerpilih,
            'selesaiInfoTerpilih' => $tugasTerpilih?->infoSelesai(),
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

        $tugas = $this->resolveTugasTerbuka(
            $request,
            JustifikasiDibuka::JENIS_PIMPINAN,
            JustifikasiDibuka::NIK_PIMPINAN
        );
        $periode = $tugas->periode;

        $pimpinan = $this->calculator->rekapSemuaKaryawan(
            $periode,
            null,
            fn (User $u) => $u->adalahPimpinan()
        );

        $selesai = $tugas->sudahSelesai();

        return response()->json([
            'pesan' => 'berhasil',
            'periode' => $periode,
            'selesai' => $selesai,
            'read_only' => $selesai,
            'selesai_info' => $tugas->infoSelesai(),
            'masih_ada_pending' => $this->masihAdaPending(
                JustifikasiDibuka::JENIS_PIMPINAN,
                JustifikasiDibuka::NIK_PIMPINAN
            ),
            'data' => $pimpinan,
        ]);
    }

    public function simpanDireksi(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->adalahDireksi(), 403, 'Anda tidak memiliki akses untuk menyimpan justifikasi SVP & VP.');

        $tugas = $this->cariTugasTerbuka(
            $request->input('periode'),
            JustifikasiDibuka::JENIS_PIMPINAN,
            JustifikasiDibuka::NIK_PIMPINAN
        );
        if ($tugas->sudahSelesai()) {
            return $this->responSudahSelesai($tugas->periode);
        }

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

        return $this->simpanPenyesuaianDanSelesaikan($request, $tugas, $user);
    }

    /** @return Collection<int, JustifikasiDibuka> */
    private function daftarTugasTerbuka(string $jenis, string $nikSvp): Collection
    {
        return JustifikasiDibuka::with('penyelesai:nik,nama')
            ->where('jenis', $jenis)
            ->where('nik_svp', $nikSvp)
            ->orderByDesc('periode')
            ->get();
    }

    /** @param Collection<int, JustifikasiDibuka> $daftarTugas */
    private function pilihPeriode(Collection $daftarTugas, mixed $diminta): ?int
    {
        if ($daftarTugas->isEmpty()) {
            return null;
        }

        if ($diminta !== null && is_numeric($diminta)) {
            $cocok = $daftarTugas->firstWhere('periode', (int) $diminta);
            if ($cocok) {
                return (int) $cocok->periode;
            }
        }

        $belumSelesai = $daftarTugas->first(fn (JustifikasiDibuka $t) => ! $t->sudahSelesai());

        return (int) ($belumSelesai?->periode ?? $daftarTugas->first()->periode);
    }

    private function resolveTugasTerbuka(Request $request, string $jenis, string $nikSvp): JustifikasiDibuka
    {
        $periodeParam = $request->query('periode');
        if ($periodeParam !== null && $periodeParam !== '') {
            return $this->cariTugasTerbuka($periodeParam, $jenis, $nikSvp);
        }

        $terbaru = JustifikasiDibuka::with('penyelesai:nik,nama')
            ->where('jenis', $jenis)
            ->where('nik_svp', $nikSvp)
            ->orderByRaw('CASE WHEN selesai_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('periode')
            ->first();

        abort_if($terbaru === null, 403, 'Belum ada tugas justifikasi yang dibuka oleh admin.');

        return $terbaru;
    }

    private function cariTugasTerbuka(mixed $periodeRaw, string $jenis, string $nikSvp): JustifikasiDibuka
    {
        $periode = is_numeric($periodeRaw) ? (int) $periodeRaw : 0;
        $tugas = $periode > 0
            ? JustifikasiDibuka::with('penyelesai:nik,nama')
                ->where('jenis', $jenis)
                ->where('nik_svp', $nikSvp)
                ->where('periode', $periode)
                ->first()
            : null;

        abort_unless($tugas !== null, 403, 'Tugas justifikasi untuk periode ini belum dibuka oleh admin.');

        return $tugas;
    }

    private function masihAdaPending(string $jenis, string $nikSvp): bool
    {
        return JustifikasiDibuka::where('jenis', $jenis)
            ->where('nik_svp', $nikSvp)
            ->whereNull('selesai_at')
            ->exists();
    }

    private function responSudahSelesai(int $periode): JsonResponse
    {
        return response()->json([
            'pesan' => 'gagal',
            'error' => "Justifikasi periode {$periode} sudah dikirim dan tidak dapat diubah lagi.",
        ], 403);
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

    private function simpanPenyesuaianDanSelesaikan(Request $request, JustifikasiDibuka $tugas, User $user): JsonResponse
    {
        $diubahOleh = (string) $user->nik;
        $dataInput = $request->input('data');

        $hasil = DB::transaction(function () use ($request, $tugas, $diubahOleh, $dataInput) {
            $terkunci = JustifikasiDibuka::whereKey($tugas->id)->lockForUpdate()->first();
            if (! $terkunci || $terkunci->sudahSelesai()) {
                return ['ok' => false, 'sudah_selesai' => true];
            }

            if (! (is_array($dataInput) && $dataInput === [])) {
                $res = $this->penyesuaianService->simpan($request->all(), $diubahOleh);
                if (! $res['ok']) {
                    return $res;
                }
            }

            $terkunci->forceFill([
                'selesai_at' => now(),
                'selesai_oleh' => $diubahOleh,
            ])->save();

            return ['ok' => true, 'tugas' => $terkunci];
        });

        if (! empty($hasil['sudah_selesai'])) {
            return $this->responSudahSelesai($tugas->periode);
        }

        if (! $hasil['ok']) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => $hasil['error'],
                'errors' => $hasil['errors'],
            ], 422);
        }

        /** @var JustifikasiDibuka $tugasSelesai */
        $tugasSelesai = $hasil['tugas'];

        return response()->json([
            'pesan' => 'berhasil',
            'selesai' => true,
            'selesai_info' => $tugasSelesai->infoSelesai($user->nama),
            'masih_ada_pending' => $this->masihAdaPending($tugasSelesai->jenis, $tugasSelesai->nik_svp),
        ]);
    }
}
