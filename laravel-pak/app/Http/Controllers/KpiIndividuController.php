<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKpiIndividuRequest;
use App\Http\Requests\UploadCapaianKuartalRequest;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\Setting;
use App\Services\KpiScoreCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KpiIndividuController extends Controller
{
    public function __construct(private readonly KpiScoreCalculator $calculator)
    {
    }

    /** Halaman utama SKI Karyawan (port dari ski_karyawan.php). */
    public function index(Request $request): View
    {
        $periode = (int) Setting::get('periode_aktif', (string) now()->year);

        return view('kpi.index', [
            'user' => $request->user(),
            'periode' => $periode,
        ]);
    }

    /** Port getKpiIndividu.php -- list + agregat KPI, JSON. */
    public function data(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $nik = $request->user()->nik;

        $hasil = $this->calculator->hitungTotalKaryawan($nik, $periode);

        $data = $hasil['items']->map(function (array $item) {
            $kpi = $item['kpi'];

            return [
                'id' => $kpi->id,
                'no_urut' => $kpi->no_urut,
                'nama' => $kpi->nama,
                'sub' => $kpi->sub,
                'tipe_kpi' => $kpi->tipe_kpi,
                'target' => $kpi->target,
                'bobot' => (float) $kpi->bobot,
                'polaritas' => $kpi->polaritas,
                'tipe_cascade' => $kpi->tipe_cascade,
                'tipe_target_bulanan' => $kpi->tipe_target_bulanan,
                'frekuensi' => $kpi->frekuensi,
                'capaian' => $item['capaian'],
                'achievement' => $item['achievement'],
                'kontribusi' => $item['kontribusi'],
            ];
        })->values();

        return response()->json([
            'pesan' => 'berhasil',
            'total_bobot' => $hasil['total_bobot'],
            'total_pencapaian' => $hasil['total_pencapaian'],
            'data' => $data,
        ]);
    }

    /** Port getDetailKpiIndividu.php -- detail read-only 1 KPI, JSON. */
    public function show(Request $request, KpiIndividu $kpi): JsonResponse
    {
        if ($kpi->karyawan_id !== $request->user()->nik) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan'], 404);
        }

        $periode = (int) $request->query('periode', now()->year);
        $hasil = $this->calculator->hitungSatuKpi($kpi, $periode);

        $dokumen = $kpi->capaianKuartal
            ->where('tahun', $periode)
            ->mapWithKeys(fn ($c) => [$c->kuartal => [
                'file' => $c->dokumen_pendukung,
                'tanggal_upload' => $c->tanggal_upload,
            ]]);

        return response()->json([
            'pesan' => 'berhasil',
            'kpi' => $kpi,
            'capaian' => $hasil['capaian'],
            'achievement' => $hasil['achievement'],
            'kontribusi' => $hasil['kontribusi'],
            'dokumen' => $dokumen,
        ]);
    }

    /** Port simpanKpiIndividu.php -- insert/update definisi KPI, JSON. */
    public function store(SimpanKpiIndividuRequest $request): JsonResponse
    {
        $nik = $request->user()->nik;
        $validated = $request->validated();

        if (empty($validated['id'])) {
            $kpi = KpiIndividu::create([
                ...collect($validated)->except(['id'])->toArray(),
                'karyawan_id' => $nik,
            ]);

            return response()->json(['pesan' => 'berhasil', 'id' => $kpi->id]);
        }

        // guard kepemilikan: hanya boleh update KPI milik NIK sendiri
        $kpi = KpiIndividu::where('id', $validated['id'])->where('karyawan_id', $nik)->first();

        if (! $kpi) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan milik Anda'], 404);
        }

        $kpi->update(collect($validated)->except(['id', 'periode'])->toArray());

        return response()->json(['pesan' => 'berhasil', 'id' => $kpi->id]);
    }

    /** Port hapusKpiIndividu.php. */
    public function destroy(Request $request, KpiIndividu $kpi): JsonResponse
    {
        if ($kpi->karyawan_id !== $request->user()->nik) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan milik Anda'], 404);
        }

        $kpi->delete();

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Port uploadCapaianKuartal.php -- upsert capaian + file, JSON. */
    public function uploadCapaian(UploadCapaianKuartalRequest $request): JsonResponse
    {
        $nik = $request->user()->nik;
        $validated = $request->validated();

        // guard kepemilikan
        $kpi = KpiIndividu::where('id', $validated['kpi_individu_id'])->where('karyawan_id', $nik)->first();

        if (! $kpi) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan milik Anda'], 404);
        }

        $namaFile = null;
        if ($request->hasFile('dokumen_pendukung')) {
            $ext = $request->file('dokumen_pendukung')->getClientOriginalExtension();
            $namaFile = "{$validated['tahun']}_{$nik}_{$kpi->id}_{$validated['kuartal']}.{$ext}";
            $request->file('dokumen_pendukung')->storeAs('fileKpiIndividu', $namaFile, 'public');
        }

        $dokumenLama = KpiCapaianKuartal::where('kpi_individu_id', $kpi->id)
            ->where('kuartal', $validated['kuartal'])
            ->where('tahun', $validated['tahun'])
            ->value('dokumen_pendukung');

        KpiCapaianKuartal::updateOrCreate(
            [
                'kpi_individu_id' => $kpi->id,
                'kuartal' => $validated['kuartal'],
                'tahun' => $validated['tahun'],
            ],
            [
                'persentase_capaian' => $validated['persentase_capaian'],
                'dokumen_pendukung' => $namaFile ?? $dokumenLama,
                'tanggal_upload' => now(),
                'diupload_oleh' => $nik,
            ]
        );

        $kpi->load('capaianKuartal');
        $satuKpi = $this->calculator->hitungSatuKpi($kpi, (int) $validated['tahun']);
        $total = $this->calculator->hitungTotalKaryawan($nik, (int) $validated['tahun']);

        return response()->json([
            'pesan' => 'berhasil',
            'kpi_id' => $kpi->id,
            'capaian' => $satuKpi['capaian'],
            'achievement' => $satuKpi['achievement'],
            'kontribusi' => $satuKpi['kontribusi'],
            'total_bobot' => $total['total_bobot'],
            'total_pencapaian' => $total['total_pencapaian'],
        ]);
    }
}
