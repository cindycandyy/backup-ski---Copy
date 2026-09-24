<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Services\HasilHardCompQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Monitor status pengerjaan ujian Hard Competency -- port penilaian_adminHard.php.
 *
 * PERBAIKAN dari sistem lama: file lama membaca tabel Soft Competency (menilai2 &
 * penilaian2) dan sama sekali tidak menyentuh tabel Hard, jadi angka yang ditampilkan
 * di halaman "Proses Penilaian Hard" selama ini bukan data Hard. Versi ini membaca
 * sesi_ujian_hard yang benar (lihat HasilHardCompQuery::statusPengerjaan).
 */
class StatusUjianHardController extends Controller
{
    public function __construct(private HasilHardCompQuery $query) {}

    public function index(): View
    {
        return view('hard-comp.status.index', [
            'periodeAktif' => (int) Setting::get('periode_aktif', (string) now()->year),
            'opsiDepartemen' => $this->opsiDepartemen(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        [$periode, $departemen] = $this->ambilFilter($request);

        $data = $this->query->statusPengerjaan($periode, $departemen);

        return response()->json([
            'pesan' => 'berhasil',
            'data' => $data,
            'ringkasan' => [
                'total' => $data->count(),
                'disimpan' => $data->where('status', 'disimpan')->count(),
                'proses' => $data->where('status', 'proses')->count(),
                'belum' => $data->where('status', 'belum')->count(),
            ],
        ]);
    }

    /**
     * @return array{0: int, 1: ?string}
     */
    private function ambilFilter(Request $request): array
    {
        $periode = (int) $request->query('periode', now()->year);
        $departemen = $request->query('departemen');
        $departemen = ($departemen === 'semua' || $departemen === '' || $departemen === null) ? null : $departemen;

        return [$periode, $departemen];
    }

    /**
     * @return list<string>
     */
    private function opsiDepartemen(): array
    {
        return User::query()
            ->whereNotNull('departemen')
            ->distinct()
            ->orderBy('departemen')
            ->pluck('departemen')
            ->all();
    }
}
