<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSettingRequest;
use App\Models\PenilaianSki;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Pengaturan umum sistem: periode (tahun) & kuartal aktif.
 *
 * Kedua nilai ini dipakai sebagai default di beberapa tempat -- DashboardController,
 * KpiIndividuController, dan SkiEvidenceController -- jadi mengubahnya langsung
 * mengganti data yang dilihat semua pengguna. Karena itu halamannya juga menampilkan
 * ringkasan dampak (lihat index()), bukan cuma form kosong.
 */
class SettingController extends Controller
{
    /** Kuartal yang boleh dipilih; jadi acuan tunggal utk form & validasi. */
    public const KUARTAL = ['Q1', 'Q2', 'Q3', 'Q4'];

    public function index(): View
    {
        $periodeAktif = (int) Setting::get('periode_aktif', (string) now()->year);
        $kuartalAktif = Setting::get('kuartal_aktif', 'Q1');

        return view('master-data.setting', [
            'periodeAktif' => $periodeAktif,
            'kuartalAktif' => $kuartalAktif,
            'opsiPeriode' => $this->opsiPeriode($periodeAktif),
            'opsiKuartal' => self::KUARTAL,
            'jumlahPenilaian' => PenilaianSki::where('periode', $periodeAktif)->count(),
        ]);
    }

    public function simpan(SimpanSettingRequest $request): JsonResponse
    {
        $validated = $request->validated();

        Setting::set('periode_aktif', (string) $validated['periode']);
        Setting::set('kuartal_aktif', $validated['kuartal']);

        return response()->json(['pesan' => 'berhasil']);
    }

    /**
     * Rentang tahun yang bisa dipilih: mencakup tahun yang sudah punya data penilaian,
     * tahun aktif saat ini, dan tahun berjalan -- lalu diberi 1 tahun ke depan supaya
     * periode baru bisa disiapkan sebelum tahunnya tiba.
     *
     * @return list<int>
     */
    private function opsiPeriode(int $periodeAktif): array
    {
        $dariData = PenilaianSki::query()->distinct()->pluck('periode')->map(fn ($p) => (int) $p)->all();
        $kandidat = array_merge($dariData, [$periodeAktif, (int) now()->year]);

        $min = min($kandidat);
        $max = max(max($kandidat), (int) now()->year) + 1;

        return range($min, $max);
    }
}
