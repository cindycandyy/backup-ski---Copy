<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSettingRequest;
use App\Models\PenilaianSoftComp;
use App\Models\Setting;
use App\Services\JadwalApprovalKpi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengaturan umum sistem: periode (tahun) & kuartal aktif.
 *
 * Kedua nilai ini dipakai sebagai default di beberapa tempat -- DashboardController dan
 * KpiIndividuController -- jadi mengubahnya langsung mengganti data yang dilihat semua
 * pengguna. Karena itu halamannya juga menampilkan ringkasan dampak (lihat index()), bukan
 * cuma form kosong.
 */
class SettingController extends Controller
{
    /** Kuartal yang boleh dipilih; jadi acuan tunggal utk form & validasi. */
    public const KUARTAL = ['Q1', 'Q2', 'Q3', 'Q4'];

    public function __construct(private readonly JadwalApprovalKpi $jadwal) {}

    public function index(): View
    {
        $periodeAktif = (int) Setting::get('periode_aktif', (string) now()->year);
        $kuartalAktif = Setting::get('kuartal_aktif', 'Q1');

        return view('master-data.setting', [
            'periodeAktif' => $periodeAktif,
            'kuartalAktif' => $kuartalAktif,
            'opsiPeriode' => $this->opsiPeriode($periodeAktif),
            'opsiKuartal' => self::KUARTAL,
            'jumlahPenilaian' => PenilaianSoftComp::where('periode', $periodeAktif)->count(),
            'jadwalApproval' => $this->jadwal->semuaJadwal(),
            'ditutupPada' => Setting::get('sistem_ditutup_pada'),
            'ditutupPesan' => Setting::get('sistem_ditutup_pesan'),
        ]);
    }

    public function simpan(SimpanSettingRequest $request): JsonResponse
    {
        $validated = $request->validated();

        Setting::set('periode_aktif', (string) $validated['periode']);
        Setting::set('kuartal_aktif', $validated['kuartal']);

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Jadwal penutupan sistem (lihat Middleware\TutupSistem). Waktu dikosongkan = sistem dibuka kembali. */
    public function simpanPenutupan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ditutup_pada' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'pesan' => ['nullable', 'string', 'max:255'],
        ], [
            'ditutup_pada.date_format' => 'Waktu penutupan tidak valid.',
            'pesan.max' => 'Keterangan maksimal 255 karakter.',
        ]);

        foreach (['sistem_ditutup_pada' => $validated['ditutup_pada'] ?? null, 'sistem_ditutup_pesan' => ($validated['ditutup_pada'] ?? null) ? ($validated['pesan'] ?? null) : null] as $key => $value) {
            $value ? Setting::set($key, $value) : Setting::where('key', $key)->delete();
        }

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Simpan 1 dari 3 jadwal musim approval target KPI (atasan1/atasan2/admin). */
    public function simpanJadwalApproval(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tier' => ['required', 'in:atasan1,atasan2,admin'],
            'tgl_mulai' => ['required', 'date'],
            'tgl_berakhir' => ['required', 'date', 'after_or_equal:tgl_mulai'],
        ], [
            'tgl_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tgl_mulai.date' => 'Tanggal mulai tidak valid.',
            'tgl_berakhir.required' => 'Tanggal berakhir wajib diisi.',
            'tgl_berakhir.date' => 'Tanggal berakhir tidak valid.',
            'tgl_berakhir.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
        ]);

        $this->jadwal->simpan($validated['tier'], $validated['tgl_mulai'], $validated['tgl_berakhir']);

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
        $dariData = PenilaianSoftComp::query()->distinct()->pluck('periode')->map(fn ($p) => (int) $p)->all();
        $kandidat = array_merge($dariData, [$periodeAktif, (int) now()->year]);

        $min = min($kandidat);
        $max = max(max($kandidat), (int) now()->year) + 1;

        return range($min, $max);
    }
}
