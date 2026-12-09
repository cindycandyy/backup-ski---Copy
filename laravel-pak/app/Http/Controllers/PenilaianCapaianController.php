<?php

namespace App\Http\Controllers;

use App\Models\AtasanKaryawan;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\KpiRiwayatApproval;
use App\Models\User;
use App\Services\KpiScoreCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Atasan langsung (B) menilai capaian kuartal karyawan (A): cek evidence vs klaim skor
 * A, lalu acc (isi skor final sendiri) atau kembalikan (catatan, A revisi & submit ulang).
 * Terpisah dari AtasanKpiController (itu approval TARGET KPI, alur beda).
 */
class PenilaianCapaianController extends Controller
{
    public function __construct(private readonly KpiScoreCalculator $calculator) {}

    /**
     * Daftar karyawan yang di-assign ke atasan yang login -- dipakai "pilih karyawan dulu".
     * HANYA karyawan yang benar-benar punya sesuatu utk ditindak (approve target KPI ATAU
     * menilai capaian) yang ditampilkan -- daftar penuh semua rekan cuma bikin atasan harus
     * cek satu-satu mana yang kosong. Diurutkan FIFO: yang pengajuan/submit-nya paling lama
     * menunggu tampil paling atas, spy tidak ada yang "keskip" ketimbunan yang baru masuk.
     */
    public function dataKaryawan(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $niks = AtasanKaryawan::where('atasan_nik', $request->user()->nik)->where('periode', $periode)->pluck('karyawan_nik');

        // Jumlah + waktu submit tertua per karyawan -- dipakai UI utk badge angka + urutan FIFO.
        $pendingApprove = KpiIndividu::whereIn('karyawan_id', $niks)
            ->where('periode', $periode)
            ->where('status_approval', 'menunggu_atasan')
            ->orderBy('id')
            ->get()
            ->groupBy('karyawan_id')
            ->map(fn ($baris) => (object) ['jumlah' => KpiIndividu::jumlahKpiUtama($baris), 'tertua' => $baris->min('created_at')?->toDateTimeString()]);

        $pendingNilai = KpiCapaianKuartal::whereHas('kpiIndividu', fn ($q) => $q->whereIn('karyawan_id', $niks)->where('periode', $periode))
            ->where('status_penilaian', 'menunggu_atasan_1')
            ->join('kpi_individu', 'kpi_individu.id', '=', 'kpi_capaian_kuartal.kpi_individu_id')
            ->selectRaw('kpi_individu.karyawan_id, count(*) as jumlah, min(kpi_capaian_kuartal.tanggal_upload) as tertua')
            ->groupBy('kpi_individu.karyawan_id')
            ->get()
            ->keyBy('karyawan_id');

        $data = User::whereIn('nik', $niks)->get(['nik', 'nama', 'jabatan', 'departemen'])
            ->map(function (User $u) use ($pendingApprove, $pendingNilai) {
                $approve = $pendingApprove->get($u->nik);
                $nilai = $pendingNilai->get($u->nik);
                $waktuTertua = collect([$approve?->tertua, $nilai?->tertua])->filter()->min();

                return [
                    'nik' => $u->nik,
                    'nama' => $u->nama,
                    'jabatan' => $u->jabatan,
                    'departemen' => $u->departemen,
                    'jumlah_pending_approve' => $approve->jumlah ?? 0,
                    'jumlah_pending_nilai' => $nilai->jumlah ?? 0,
                    'menunggu_sejak' => $waktuTertua,
                ];
            })
            ->filter(fn (array $k) => $k['jumlah_pending_approve'] > 0 || $k['jumlah_pending_nilai'] > 0)
            ->sortBy('menunggu_sejak')
            ->values();

        return response()->json(['pesan' => 'berhasil', 'data' => $data]);
    }

    /** Semua KPI aktif milik 1 karyawan + capaian tiap kuartal (evidence, klaim, status penilaian). */
    public function dataCapaianKaryawan(Request $request, string $nik): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);

        if (! $this->diAssignKe($request->user()->nik, $nik, $periode)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Karyawan ini bukan anggota tim Anda'], 404);
        }

        $pegawai = User::firstWhere('nik', $nik);

        $kpiList = KpiIndividu::with('capaianKuartal.dokumen')
            ->untukKaryawanPeriode($nik, $periode)
            ->aktif()
            ->bukanWajib()
            ->urutNoUrut()
            ->orderBy('id')
            ->get()
            ->map(function (KpiIndividu $kpi) use ($periode) {
                $capaian = $kpi->capaianKuartal->where('tahun', $periode)->mapWithKeys(fn (KpiCapaianKuartal $c) => [$c->kuartal => [
                    'id' => $c->id,
                    'persentase_capaian' => $c->persentase_capaian !== null ? (float) $c->persentase_capaian : null,
                    'target_angka' => $c->target_angka !== null ? (float) $c->target_angka : null,
                    'realisasi' => $c->realisasi !== null ? (float) $c->realisasi : null,
                    'dokumen' => $c->namaFileDokumen(),
                    'klaim_skor' => $c->klaim_skor,
                    'catatan_karyawan' => $c->catatan_karyawan,
                    'status_penilaian' => $c->status_penilaian,
                    'skor_final' => $c->skor_final,
                    'catatan_pengembalian' => $c->catatan_pengembalian,
                ]]);

                // achievement/kontribusi dihitung dari sumber yang sama (KpiScoreCalculator)
                // spy angka di dropdown "Lihat Rumus" konsisten dgn yang tampil di dashboard karyawan.
                $hasil = $this->calculator->hitungSatuKpi($kpi, $periode);

                return [
                    'id' => $kpi->id,
                    'nama' => $kpi->nama,
                    'induk' => $kpi->induk,
                    'sub' => $kpi->sub,
                    'target' => $kpi->target,
                    'satuan' => $kpi->satuan_realisasi ?: $kpi->satuan,
                    'bobot' => (float) $kpi->bobot,
                    'polaritas' => $kpi->polaritas,
                    'frekuensi' => $kpi->frekuensi,
                    'kriteria_skor_4' => $kpi->kriteria_skor_4,
                    'kriteria_skor_3' => $kpi->kriteria_skor_3,
                    'kriteria_skor_2' => $kpi->kriteria_skor_2,
                    'kriteria_skor_1' => $kpi->kriteria_skor_1,
                    'kuartal_wajib' => $this->calculator->kuartalWajib($kpi->frekuensi, $periode),
                    'capaian' => $capaian,
                    'achievement' => $hasil['achievement'],
                    'kontribusi' => $hasil['kontribusi'],
                    'gabungan' => $hasil['gabungan'],
                    'akumulasi' => $kpi->dataAkumulasi((int) $periode),
                ];
            });

        return response()->json([
            'pesan' => 'berhasil',
            'pegawai' => ['nik' => $pegawai->nik, 'nama' => $pegawai->nama, 'jabatan' => $pegawai->jabatan, 'departemen' => $pegawai->departemen],
            'data' => $kpiList,
        ]);
    }

    public function nilai(Request $request, KpiCapaianKuartal $capaian): JsonResponse
    {
        $validated = $request->validate([
            'skor_final' => ['required', 'integer', 'min:1', 'max:4'],
        ]);

        if (! $this->bolehDiproses($request, $capaian)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak ditemukan atau bukan anggota tim Anda'], 404);
        }

        $berhasil = DB::transaction(function () use ($capaian, $request, $validated) {
            // Re-lock & re-check status DI DALAM transaksi -- cegah double-klik/2 request
            // nyaris bersamaan (nilai() vs kembalikan()) sama-sama lolos cek di luar transaksi
            // lalu saling menimpa (lihat pola sama di PenilaianCapaianApprovalController).
            $terkunci = KpiCapaianKuartal::whereKey($capaian->id)->lockForUpdate()->first();

            if (! $terkunci || $terkunci->status_penilaian !== 'menunggu_atasan_1') {
                return false;
            }

            $terkunci->update([
                'status_penilaian' => 'menunggu_atasan_2',
                'skor_final' => $validated['skor_final'],
                'dinilai_oleh' => $request->user()->nik,
                'catatan_pengembalian' => null,
                'dikembalikan_oleh' => null,
            ]);

            KpiRiwayatApproval::create([
                'kpi_capaian_kuartal_id' => $capaian->id,
                'fase' => 'capaian',
                'aksi' => 'approve',
                'tingkat' => 'atasan_1',
                'oleh' => $request->user()->nik,
                'catatan' => 'Skor final: '.$validated['skor_final'].' / 4',
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak ditemukan atau sudah diproses sebelumnya'], 404);
        }

        Log::info('Capaian KPI dinilai atasan', ['capaian_id' => $capaian->id, 'skor' => $validated['skor_final'], 'oleh' => $request->user()->nik]);

        return response()->json(['pesan' => 'berhasil']);
    }

    public function kembalikan(Request $request, KpiCapaianKuartal $capaian): JsonResponse
    {
        $validated = $request->validate([
            'catatan_pengembalian' => ['required', 'string', 'max:1000'],
        ]);

        if (! $this->bolehDiproses($request, $capaian)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak ditemukan atau bukan anggota tim Anda'], 404);
        }

        $berhasil = DB::transaction(function () use ($capaian, $request, $validated) {
            // Re-lock & re-check status DI DALAM transaksi -- lihat komentar sama di nilai().
            $terkunci = KpiCapaianKuartal::whereKey($capaian->id)->lockForUpdate()->first();

            if (! $terkunci || $terkunci->status_penilaian !== 'menunggu_atasan_1') {
                return false;
            }

            $terkunci->update([
                'status_penilaian' => 'dikembalikan',
                'catatan_pengembalian' => $validated['catatan_pengembalian'],
                'dikembalikan_oleh' => $request->user()->nik,
            ]);

            KpiRiwayatApproval::create([
                'kpi_capaian_kuartal_id' => $capaian->id,
                'fase' => 'capaian',
                'aksi' => 'kembalikan',
                'tingkat' => 'atasan_1',
                'oleh' => $request->user()->nik,
                'catatan' => $validated['catatan_pengembalian'],
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $berhasil) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Data tidak ditemukan atau sudah diproses sebelumnya'], 404);
        }

        Log::info('Capaian KPI dikembalikan atasan', ['capaian_id' => $capaian->id, 'oleh' => $request->user()->nik]);

        return response()->json(['pesan' => 'berhasil']);
    }

    private function diAssignKe(string $atasanNik, string $karyawanNik, int $periode): bool
    {
        return AtasanKaryawan::where('atasan_nik', $atasanNik)->where('karyawan_nik', $karyawanNik)->where('periode', $periode)->exists();
    }

    private function bolehDiproses(Request $request, KpiCapaianKuartal $capaian): bool
    {
        if ($capaian->status_penilaian !== 'menunggu_atasan_1') {
            return false;
        }

        $kpi = $capaian->kpiIndividu;

        return $this->diAssignKe($request->user()->nik, $kpi->karyawan_id, $kpi->periode);
    }
}
