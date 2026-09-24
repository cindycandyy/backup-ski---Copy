<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKpiIndividuRequest;
use App\Http\Requests\UploadCapaianKuartalRequest;
use App\Models\KpiCapaianDokumen;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\Setting;
use App\Services\KpiScoreCalculator;
use App\Services\PenilaianCapaianResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class KpiIndividuController extends Controller
{
    public function __construct(
        private readonly KpiScoreCalculator $calculator,
        private readonly PenilaianCapaianResolver $resolver,
    ) {}

    /**
     * KPI frekuensi=Monthly punya beberapa baris capaian per kuartal (1/bulan) -- kunci
     * "Q1" dst tidak cukup, perlu "Q1-3" (kuartal-bulan) supaya tidak saling menimpa.
     * KPI lain (bulan=NULL) tetap pakai kunci kuartal polos seperti sebelumnya.
     */
    private function kunciPenilaian(KpiCapaianKuartal $c): string
    {
        return $c->bulan !== null ? "{$c->kuartal}-{$c->bulan}" : $c->kuartal;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPenilaianCapaian(KpiCapaianKuartal $c, string $karyawanNik, int $periode): array
    {
        $label = $this->resolver->labelUntukKaryawan(
            $c->status_penilaian,
            $karyawanNik,
            $periode,
            $c->dinilai_oleh,
            $c->dikembalikan_oleh,
            $c->skor_final,
        );

        return [
            'bulan' => $c->bulan,
            'persentase_capaian' => $c->persentase_capaian !== null ? (float) $c->persentase_capaian : null,
            'klaim_skor' => $c->klaim_skor,
            'catatan_karyawan' => $c->catatan_karyawan,
            'status_penilaian' => $c->status_penilaian,
            'skor_final' => $c->skor_final,
            'catatan_pengembalian' => $c->catatan_pengembalian,
            'status_penilaian_label' => $label['label'],
            'nama_reviewer_aktif' => $label['nama_reviewer_aktif'],
        ];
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

    /**
     * Port getKpiIndividu.php -- list + agregat KPI, JSON.
     *
     * Total bobot/pencapaian dihitung HANYA dari KPI yang sudah 'aktif' (lolos approval),
     * lewat KpiScoreCalculator::hitungTotalKaryawan() seperti biasa. Tapi daftar KPI yang
     * ditampilkan ke karyawan mencakup SEMUA status_approval (termasuk menunggu_atasan/
     * menunggu_admin/ditolak) -- karyawan harus tetap bisa lihat status & catatan
     * penolakan KPI miliknya sendiri, bukan cuma yang sudah aktif.
     */
    public function data(Request $request): JsonResponse
    {
        $periode = (int) $request->query('periode', now()->year);
        $nik = $request->user()->nik;

        $hasil = $this->calculator->hitungTotalKaryawan($nik, $periode);
        $achievementPerId = $hasil['items']->keyBy(fn (array $item) => $item['kpi']->id);

        $semuaKpi = KpiIndividu::with('capaianKuartal.dokumen')
            ->untukKaryawanPeriode($nik, $periode)
            ->orderBy('no_urut')
            ->orderBy('id')
            ->get();

        $data = $semuaKpi->map(function (KpiIndividu $kpi) use ($achievementPerId, $periode) {
            $item = $achievementPerId->get($kpi->id);
            $hasilKpi = $item ?? $this->calculator->hitungSatuKpi($kpi, $periode);

            $penilaian = $kpi->capaianKuartal
                ->where('tahun', $periode)
                ->mapWithKeys(fn (KpiCapaianKuartal $c) => [$this->kunciPenilaian($c) => $this->formatPenilaianCapaian($c, $kpi->karyawan_id, $periode)]);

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
                'definisi' => $kpi->definisi,
                'formula_penilaian' => $kpi->formula_penilaian,
                'kriteria_skor_4' => $kpi->kriteria_skor_4,
                'kriteria_skor_3' => $kpi->kriteria_skor_3,
                'kriteria_skor_2' => $kpi->kriteria_skor_2,
                'kriteria_skor_1' => $kpi->kriteria_skor_1,
                'capaian' => $hasilKpi['capaian'],
                'achievement' => $hasilKpi['achievement'],
                'kontribusi' => $hasilKpi['kontribusi'],
                'kuartal_wajib' => $this->calculator->kuartalWajib($kpi->frekuensi),
                'status_approval' => $kpi->status_approval,
                'skor_atasan' => $kpi->skor_atasan,
                'catatan_penolakan' => $kpi->catatan_penolakan,
                'penilaian' => $penilaian,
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

        $kpi->load('capaianKuartal.dokumen');

        $dokumen = $kpi->capaianKuartal
            ->where('tahun', $periode)
            ->mapWithKeys(fn (KpiCapaianKuartal $c) => [$this->kunciPenilaian($c) => [
                'files' => $c->namaFileDokumen(),
                // 'files_detail' punya id -- dipakai tombol hapus per file. Cuma dokumen dari
                // tabel baru (kpi_capaian_dokumen) yang punya id; fallback kolom lama
                // dokumen_pendukung (data sebelum migrasi multi-file) sengaja tidak disertakan
                // di sini, jadi tidak dapat tombol hapus (tidak ada row yang bisa dihapus).
                'files_detail' => $c->dokumen->map(fn ($d) => ['id' => $d->id, 'nama_file' => $d->nama_file])->values(),
                'tanggal_upload' => $c->tanggal_upload,
            ]]);

        $penilaian = $kpi->capaianKuartal
            ->where('tahun', $periode)
            ->mapWithKeys(fn (KpiCapaianKuartal $c) => [$this->kunciPenilaian($c) => $this->formatPenilaianCapaian($c, $kpi->karyawan_id, $periode)]);

        return response()->json([
            'pesan' => 'berhasil',
            'kpi' => $kpi,
            'capaian' => $hasil['capaian'],
            'achievement' => $hasil['achievement'],
            'kontribusi' => $hasil['kontribusi'],
            'dokumen' => $dokumen,
            'kuartal_wajib' => $this->calculator->kuartalWajib($kpi->frekuensi),
            'status_approval' => $kpi->status_approval,
            'skor_atasan' => $kpi->skor_atasan,
            'catatan_penolakan' => $kpi->catatan_penolakan,
            'penilaian' => $penilaian,
        ]);
    }

    /**
     * Port simpanKpiIndividu.php -- insert/update definisi KPI, JSON.
     *
     * Karyawan (termasuk yang berperan admin, kalau bikin KPI miliknya SENDIRI di sini)
     * selalu masuk status 'menunggu_atasan' -- endpoint ini murni self-service "isi KPI
     * saya sendiri", jadi TIDAK ADA jalur self-approve di sini walau akunnya admin
     * (itu perbedaan penting dari Admin\KpiIndividuAdminController yang memang tempat
     * admin mengelola KPI orang lain sbg approver, konteks yg beda). Edit oleh pemilik
     * = submit ulang -> reset ke 'menunggu_atasan', bersihkan jejak approval sebelumnya
     * (skor/catatan/penolak), supaya atasan menilai versi terbaru.
     */
    public function store(SimpanKpiIndividuRequest $request): JsonResponse
    {
        $nik = $request->user()->nik;
        $validated = $request->validated();

        if (empty($validated['id'])) {
            $kpi = DB::transaction(function () use ($request, $validated, $nik) {
                // Lock semua baris KPI existing punya karyawan+periode ini SEBELUM cek ulang
                // cap 100% -- request lain yg juga mau insert utk NIK+periode sama harus
                // antre di lock ini, jadi tidak ada 2 insert lolos cek dgn baca total yg sama.
                KpiIndividu::where('karyawan_id', $nik)->where('periode', $validated['periode'])
                    ->lockForUpdate()->get();

                $pesan = $request->cekCapBobot($nik, (int) $validated['periode'], (float) $validated['bobot']);
                if ($pesan) {
                    return ['error' => $pesan];
                }

                return KpiIndividu::create([
                    ...collect($validated)->except(['id'])->toArray(),
                    'karyawan_id' => $nik,
                    'status_approval' => 'menunggu_atasan',
                ]);
            });

            if (is_array($kpi)) {
                return response()->json(['pesan' => 'gagal', 'errors' => ['bobot' => [$kpi['error']]]], 422);
            }

            return response()->json(['pesan' => 'berhasil', 'id' => $kpi->id]);
        }

        // guard kepemilikan: hanya boleh update KPI milik NIK sendiri
        $kpi = KpiIndividu::where('id', $validated['id'])->where('karyawan_id', $nik)->first();

        if (! $kpi) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan milik Anda'], 404);
        }

        // Sama spt destroy() -- begitu ada capaian yang sudah mulai/selesai dinilai (bukan lagi
        // 'belum_dinilai'), karyawan (termasuk admin yg edit KPI SENDIRI di sini) tidak boleh
        // edit definisi KPI (terutama bobot) lagi tanpa reset approval. Tanpa guard ini: bobot
        // bisa dinaikkan SETELAH skor disetujui, lalu tinggal minta atasan rubber-stamp ulang --
        // skor lama x bobot baru = nilai membengkak tanpa evidence direview. Sengaja TIDAK
        // dikecualikan utk $isAdmin -- endpoint ini murni self-service "isi KPI saya sendiri",
        // bukan tempat admin mengelola KPI org lain (itu Admin\KpiIndividuAdminController).
        if (in_array($kpi->status_approval, ['aktif', 'menunggu_atasan_2', 'menunggu_admin'], true)) {
            $adaCapaianDinilai = $kpi->capaianKuartal()
                ->where('status_penilaian', '!=', 'belum_dinilai')
                ->exists();

            if ($adaCapaianDinilai) {
                return response()->json(['pesan' => 'gagal', 'error' => 'KPI ini sudah punya capaian yang mulai/selesai dinilai, tidak bisa diedit sendiri lagi. Hubungi admin kalau perlu revisi.'], 422);
            }
        }

        $perubahan = collect($validated)->except(['id', 'periode'])->toArray();
        $perubahan['status_approval'] = 'menunggu_atasan';
        $perubahan['skor_atasan'] = null;
        $perubahan['catatan_penolakan'] = null;
        $perubahan['ditolak_oleh'] = null;
        // Bersihkan juga jejak Atasan-2 (skor_atasan_2/catatan_atasan_2/disetujui_atasan_2_oleh)
        // -- kalau tidak, versi baru KPI ini bisa menampilkan catatan approval Atasan-2 dari
        // versi lama yang sudah tidak relevan, seolah versi baru sudah pernah disetujui.
        $perubahan['skor_atasan_2'] = null;
        $perubahan['catatan_atasan_2'] = null;
        $perubahan['disetujui_atasan_2_oleh'] = null;

        $hasil = DB::transaction(function () use ($request, $nik, $kpi, $validated, $perubahan) {
            // Lock semua baris KPI existing punya karyawan+periode ini (termasuk baris $kpi
            // sendiri) sblm cek ulang cap 100% -- sama spt jalur create, cegah 2 edit
            // bersamaan yg masing-masing menaikkan bobot lolos cek dgn baca total yg sama.
            KpiIndividu::where('karyawan_id', $nik)->where('periode', $kpi->periode)
                ->lockForUpdate()->get();

            $pesan = $request->cekCapBobot($nik, (int) $kpi->periode, (float) $validated['bobot'], $kpi->id);
            if ($pesan) {
                return ['error' => $pesan];
            }

            $kpi->update($perubahan);

            return $kpi;
        });

        if (is_array($hasil)) {
            return response()->json(['pesan' => 'gagal', 'errors' => ['bobot' => [$hasil['error']]]], 422);
        }

        return response()->json(['pesan' => 'berhasil', 'id' => $kpi->id]);
    }

    /**
     * Port hapusKpiIndividu.php. Pemilik boleh hapus KPI-nya sendiri SELAMA belum lolos
     * approval (masih menunggu_atasan atau sudah ditolak) -- begitu ada keputusan atasan/
     * admin tercatat (menunggu_atasan_2/menunggu_admin/aktif), karyawan tidak boleh
     * menghapusnya sendiri lagi supaya tidak bisa menghindari evaluasi yang sudah berjalan
     * tanpa jejak. Admin tetap boleh hapus kapan saja.
     */
    public function destroy(Request $request, KpiIndividu $kpi): JsonResponse
    {
        $isAdmin = $request->user()->hasRole('admin');

        if ($kpi->karyawan_id !== $request->user()->nik && ! $isAdmin) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan atau bukan milik Anda'], 404);
        }

        if (! $isAdmin && ! in_array($kpi->status_approval, ['menunggu_atasan', 'ditolak'], true)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI ini sudah diproses atasan/admin, tidak bisa dihapus sendiri.'], 422);
        }

        $kpi->delete();

        return response()->json(['pesan' => 'berhasil']);
    }

    /**
     * Hapus SATU file evidence (bukan seluruh KPI) -- dipakai saat karyawan mau ganti file
     * sebelum submit ulang, mis. capaiannya baru saja dikembalikan atasan dan evidence lama
     * sudah tidak relevan. Guard status_penilaian sama seperti uploadCapaian(): cuma boleh
     * selama capaian masih di tahap yang bisa diedit karyawan (belum_dinilai/menunggu_atasan_1/
     * dikembalikan) -- begitu atasan mulai memprosesnya, dokumen historis tidak boleh diutak-atik.
     */
    public function destroyDokumen(Request $request, KpiCapaianDokumen $dokumen): JsonResponse
    {
        $capaian = $dokumen->capaianKuartal;
        $kpi = $capaian->kpiIndividu;

        if (! $kpi || $kpi->karyawan_id !== $request->user()->nik) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Dokumen tidak ditemukan atau bukan milik Anda'], 404);
        }

        if (! in_array($capaian->status_penilaian, ['belum_dinilai', 'menunggu_atasan_1', 'dikembalikan'], true)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Capaian ini sudah diproses lebih lanjut oleh atasan, dokumennya tidak bisa dihapus lagi.'], 422);
        }

        Storage::disk('public')->delete('fileKpiIndividu/'.$dokumen->nama_file);
        $dokumen->delete();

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

        // Kunci edit begitu atasan 1 sudah mulai memprosesnya lebih lanjut (acc ke atasan 2,
        // atau sudah disetujui final) -- karyawan cuma boleh edit selagi masih di antrian
        // review pertama ATAU sedang direvisi krn dikembalikan. Tanpa guard ini, submit ulang
        // diam-diam mereset penilaian yang sudah berjalan/selesai (lihat komentar di bawah).
        $existing = KpiCapaianKuartal::where('kpi_individu_id', $kpi->id)
            ->where('kuartal', $validated['kuartal'])
            ->where('tahun', $validated['tahun'])
            ->where('bulan', $validated['bulan'] ?? null)
            ->first();

        if ($existing && ! in_array($existing->status_penilaian, ['belum_dinilai', 'menunggu_atasan_1', 'dikembalikan'], true)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Capaian ini sudah diproses lebih lanjut oleh atasan, tidak bisa diedit lagi.'], 422);
        }

        // Submit baru ATAU submit ulang setelah dikembalikan -> selalu masuk antrian
        // atasan langsung (B) lagi, klaim & jejak penilaian sebelumnya di-reset.
        // Dibungkus transaction krn multi-write (capaian + hapus/ganti dokumen) -- kalau
        // upload file kedua gagal di tengah loop, capaian jgn sampai ter-commit dgn dokumen
        // cuma separuh terganti.
        $capaian = DB::transaction(function () use ($request, $kpi, $validated, $nik) {
            $capaian = KpiCapaianKuartal::updateOrCreate(
                [
                    'kpi_individu_id' => $kpi->id,
                    'kuartal' => $validated['kuartal'],
                    'tahun' => $validated['tahun'],
                    'bulan' => $validated['bulan'] ?? null,
                ],
                [
                    'persentase_capaian' => $validated['persentase_capaian'],
                    'tanggal_upload' => now(),
                    'diupload_oleh' => $nik,
                    'klaim_skor' => $validated['klaim_skor'],
                    'catatan_karyawan' => $validated['catatan_karyawan'] ?? null,
                    'status_penilaian' => 'menunggu_atasan_1',
                    'skor_final' => null,
                    'dinilai_oleh' => null,
                    'disetujui_oleh' => null,
                    'catatan_pengembalian' => null,
                    'dikembalikan_oleh' => null,
                ]
            );

            // Submit ulang = reset penilaian (lihat komentar di atas) -- dokumen lama ikut
            // dibersihkan & diganti set baru, supaya evidence yang direview selalu evidence
            // versi terbaru, bukan campuran lama+baru.
            if ($request->hasFile('dokumen_pendukung')) {
                $capaian->dokumen()->delete();

                foreach ($request->file('dokumen_pendukung') as $urutan => $file) {
                    $ext = $file->getClientOriginalExtension();
                    $labelPeriode = $validated['kuartal'].(isset($validated['bulan']) ? '-B'.$validated['bulan'] : '');
                    $namaFile = "{$validated['tahun']}_{$nik}_{$kpi->id}_{$labelPeriode}_".($urutan + 1).".{$ext}";
                    $file->storeAs('fileKpiIndividu', $namaFile, 'public');

                    $capaian->dokumen()->create(['nama_file' => $namaFile, 'urutan' => $urutan + 1]);
                }
            }

            return $capaian;
        });

        $kpi->load('capaianKuartal.dokumen');
        $satuKpi = $this->calculator->hitungSatuKpi($kpi, (int) $validated['tahun']);
        $total = $this->calculator->hitungTotalKaryawan($nik, (int) $validated['tahun']);

        $penilaian = $kpi->capaianKuartal
            ->where('tahun', (int) $validated['tahun'])
            ->mapWithKeys(fn (KpiCapaianKuartal $c) => [$this->kunciPenilaian($c) => $this->formatPenilaianCapaian($c, $nik, (int) $validated['tahun'])]);

        return response()->json([
            'pesan' => 'berhasil',
            'kpi_id' => $kpi->id,
            'capaian' => $satuKpi['capaian'],
            'achievement' => $satuKpi['achievement'],
            'kontribusi' => $satuKpi['kontribusi'],
            'total_bobot' => $total['total_bobot'],
            'total_pencapaian' => $total['total_pencapaian'],
            'kuartal_wajib' => $this->calculator->kuartalWajib($kpi->frekuensi),
            'penilaian' => $penilaian,
        ]);
    }
}
