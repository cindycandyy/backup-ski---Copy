<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AtasanKaryawan;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\KpiRiwayatApproval;
use App\Services\KpiScoreCalculator;
use App\Support\PegawaiLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Gate ke-2 & ke-3 rantai penilaian capaian: atasan dari atasan (C) approve hasil kerja
 * B, lalu admin approve final. Dua gate berurutan, bentuk sama (approve tanpa skor,
 * kembalikan dengan catatan) -- pola sama dgn KpiApprovalController (approval target KPI).
 */
class PenilaianCapaianApprovalController extends Controller
{
    public function __construct(private readonly KpiScoreCalculator $calculator) {}

    /** C: capaian yang sudah dinilai B, di bawah rantai atasan C. */
    public function dataPendingAtasan2(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $cNik = $request->user()->nik;

        // B mana saja yang atasannya adalah C, lalu A mana saja yang atasannya termasuk daftar B itu.
        $bNiks = AtasanKaryawan::where('atasan_nik', $cNik)->where('periode', $periode)->pluck('karyawan_nik');
        $aNiks = AtasanKaryawan::whereIn('atasan_nik', $bNiks)->where('periode', $periode)->pluck('karyawan_nik');

        $data = $this->formatList($aNiks, $periode, 'menunggu_atasan_2');

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function approveAtasan2(Request $request, KpiCapaianKuartal $capaian): JsonResponse
    {
        $validated = $request->validate(['catatan_atasan_2' => ['required', 'string', 'max:1000']]);

        if (! $this->bolehDiprosesC($request, $capaian)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak ditemukan atau bukan bagian tim Anda'], 404);
        }

        $berhasil = DB::transaction(function () use ($capaian, $request, $validated) {
            // Re-lock & re-check status DI DALAM transaksi -- cegah 2 atasan-2/admin
            // approve+kembalikan baris capaian yang sama nyaris bersamaan.
            $terkunci = KpiCapaianKuartal::whereKey($capaian->id)->lockForUpdate()->first();

            if (! $terkunci || $terkunci->status_penilaian !== 'menunggu_atasan_2') {
                return false;
            }

            $terkunci->update([
                'status_penilaian' => 'menunggu_admin',
                'disetujui_oleh' => $request->user()->nik,
                'catatan_atasan_2' => $validated['catatan_atasan_2'],
                'catatan_pengembalian' => null,
                'dikembalikan_oleh' => null,
            ]);

            KpiRiwayatApproval::create([
                'kpi_capaian_kuartal_id' => $capaian->id,
                'fase' => 'capaian',
                'aksi' => 'approve',
                'tingkat' => 'atasan_2',
                'oleh' => $request->user()->nik,
                'catatan' => $validated['catatan_atasan_2'],
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak ditemukan atau sudah diproses sebelumnya'], 404);
        }

        return response()->json(['pesan' => 'berhasil']);
    }

    public function kembalikanAtasan2(Request $request, KpiCapaianKuartal $capaian): JsonResponse
    {
        $validated = $request->validate(['catatan_pengembalian' => ['required', 'string', 'max:1000']]);

        if (! $this->bolehDiprosesC($request, $capaian)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak ditemukan atau bukan bagian tim Anda'], 404);
        }

        // Dikembalikan ke B (atasan langsung), bukan langsung ke A -- kesalahan ada di
        // penilaian B, bukan di evidence A. B menilai ulang, baru masuk antrian C lagi.
        $berhasil = DB::transaction(function () use ($capaian, $request, $validated) {
            $terkunci = KpiCapaianKuartal::whereKey($capaian->id)->lockForUpdate()->first();

            if (! $terkunci || $terkunci->status_penilaian !== 'menunggu_atasan_2') {
                return false;
            }

            $terkunci->update([
                'status_penilaian' => 'menunggu_atasan_1',
                'catatan_pengembalian' => $validated['catatan_pengembalian'],
                'dikembalikan_oleh' => $request->user()->nik,
            ]);

            KpiRiwayatApproval::create([
                'kpi_capaian_kuartal_id' => $capaian->id,
                'fase' => 'capaian',
                'aksi' => 'kembalikan',
                'tingkat' => 'atasan_2',
                'oleh' => $request->user()->nik,
                'catatan' => $validated['catatan_pengembalian'],
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak ditemukan atau sudah diproses sebelumnya'], 404);
        }

        return response()->json(['pesan' => 'berhasil']);
    }

    /** Admin: gate akhir, semua karyawan. */
    public function dataPendingAdmin(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $aNiks = KpiIndividu::where('periode', $periode)->distinct()->pluck('karyawan_id');

        $data = $this->formatList($aNiks, $periode, 'menunggu_admin');

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    public function approveAdmin(Request $request, KpiCapaianKuartal $capaian): JsonResponse
    {
        $berhasil = DB::transaction(function () use ($capaian, $request) {
            $terkunci = KpiCapaianKuartal::whereKey($capaian->id)->lockForUpdate()->first();

            if (! $terkunci || $terkunci->status_penilaian !== 'menunggu_admin') {
                return false;
            }

            $terkunci->update(['status_penilaian' => 'disetujui']);

            KpiRiwayatApproval::create([
                'kpi_capaian_kuartal_id' => $capaian->id,
                'fase' => 'capaian',
                'aksi' => 'approve',
                'tingkat' => 'admin',
                'oleh' => $request->user()->nik,
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak dalam status menunggu admin'], 404);
        }

        return response()->json(['pesan' => 'berhasil']);
    }

    public function kembalikanAdmin(Request $request, KpiCapaianKuartal $capaian): JsonResponse
    {
        $validated = $request->validate(['catatan_pengembalian' => ['required', 'string', 'max:1000']]);

        // Balik ke atasan langsung (B) utk dinilai ulang -- konsisten dgn pola "kembalikan
        // ke pihak sebelumnya", bukan ke karyawan (A) langsung.
        $berhasil = DB::transaction(function () use ($capaian, $request, $validated) {
            $terkunci = KpiCapaianKuartal::whereKey($capaian->id)->lockForUpdate()->first();

            if (! $terkunci || $terkunci->status_penilaian !== 'menunggu_admin') {
                return false;
            }

            $terkunci->update([
                'status_penilaian' => 'menunggu_atasan_1',
                'catatan_pengembalian' => $validated['catatan_pengembalian'],
                'dikembalikan_oleh' => $request->user()->nik,
            ]);

            KpiRiwayatApproval::create([
                'kpi_capaian_kuartal_id' => $capaian->id,
                'fase' => 'capaian',
                'aksi' => 'kembalikan',
                'tingkat' => 'admin',
                'oleh' => $request->user()->nik,
                'catatan' => $validated['catatan_pengembalian'],
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak dalam status menunggu admin'], 404);
        }

        return response()->json(['pesan' => 'berhasil']);
    }

    private function bolehDiprosesC(Request $request, KpiCapaianKuartal $capaian): bool
    {
        if ($capaian->status_penilaian !== 'menunggu_atasan_2') {
            return false;
        }

        $kpi = $capaian->kpiIndividu;
        $bNik = AtasanKaryawan::where('karyawan_nik', $kpi->karyawan_id)->where('periode', $kpi->periode)->value('atasan_nik');

        if (! $bNik) {
            return false;
        }

        return AtasanKaryawan::where('atasan_nik', $request->user()->nik)->where('karyawan_nik', $bNik)->where('periode', $kpi->periode)->exists();
    }

    /**
     * @param  Collection<int, string>  $niks
     * @return Collection<int, array<string, mixed>>
     */
    private function formatList($niks, int $periode, string $status)
    {
        $pegawaiByNik = PegawaiLookup::byNik($niks);

        return KpiCapaianKuartal::whereHas('kpiIndividu', fn ($q) => $q->whereIn('karyawan_id', $niks)->where('periode', $periode))
            ->where('status_penilaian', $status)
            ->with(['kpiIndividu.capaianKuartal', 'dokumen'])
            ->orderBy('kpi_individu_id')
            ->get()
            ->map(function (KpiCapaianKuartal $c) use ($periode, $pegawaiByNik) {
                $kpi = $c->kpiIndividu;
                $pegawai = $pegawaiByNik->get($kpi->karyawan_id);
                $hasil = $this->calculator->hitungSatuKpi($kpi, $periode);

                return [
                    'id' => $c->id,
                    'kpi_individu_id' => $kpi->id,
                    'kuartal' => $c->kuartal,
                    'tahun' => $c->tahun,
                    'karyawan_nik' => $kpi->karyawan_id,
                    'karyawan_nama' => $pegawai->nama ?? '-',
                    'kpi_nama' => $kpi->nama,
                    'target' => $kpi->target,
                    'target_angka' => $c->target_angka !== null ? (float) $c->target_angka : null,
                    'satuan' => $kpi->satuan_realisasi ?: $kpi->satuan,
                    'bobot' => (float) $kpi->bobot,
                    'polaritas' => $kpi->polaritas,
                    'frekuensi' => $kpi->frekuensi,
                    'persentase_capaian' => $c->persentase_capaian !== null ? (float) $c->persentase_capaian : null,
                    'realisasi' => $c->realisasi !== null ? (float) $c->realisasi : null,
                    'dokumen' => $c->namaFileDokumen(),
                    'klaim_skor' => $c->klaim_skor,
                    'catatan_karyawan' => $c->catatan_karyawan,
                    'skor_final' => $c->skor_final,
                    'kriteria_skor_4' => $kpi->kriteria_skor_4,
                    'kriteria_skor_3' => $kpi->kriteria_skor_3,
                    'kriteria_skor_2' => $kpi->kriteria_skor_2,
                    'kriteria_skor_1' => $kpi->kriteria_skor_1,
                    'catatan_atasan_2' => $c->catatan_atasan_2,
                    'capaian' => $hasil['capaian'],
                    'achievement' => $hasil['achievement'],
                    'kontribusi' => $hasil['kontribusi'],
                    'gabungan' => $hasil['gabungan'],
                    'akumulasi' => $kpi->dataAkumulasi((int) $periode),
                    'kuartal_wajib' => $this->calculator->kuartalWajib($kpi->frekuensi, $periode),
                ];
            });
    }
}
