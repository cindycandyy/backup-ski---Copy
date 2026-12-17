<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKpiIndividuRequest;
use App\Http\Requests\UploadCapaianKuartalRequest;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\KpiRiwayatApproval;
use App\Models\Setting;
use App\Services\BobotLabaBersih;
use App\Services\KpiExcelParser;
use App\Services\KpiScoreCalculator;
use App\Services\PenilaianCapaianResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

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
            'id' => $c->id,
            'bulan' => $c->bulan,
            'persentase_capaian' => $c->persentase_capaian !== null ? (float) $c->persentase_capaian : null,
            'target_angka' => $c->target_angka !== null ? (float) $c->target_angka : null,
            'realisasi' => $c->realisasi !== null ? (float) $c->realisasi : null,
            'dokumen' => $c->namaFileDokumen(),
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

        $semuaKpi = KpiIndividu::with([
            'capaianKuartal' => fn ($q) => $q->withoutGlobalScope('terkirim')->where('tahun', $periode)->with('dokumen'),
            'capaianTermasukDraft' => fn ($q) => $q->where('tahun', $periode)->with('dokumen'),
        ])
            ->untukKaryawanPeriode($nik, $periode)
            ->urutNoUrut()
            ->orderBy('id')
            ->get();

        $data = $semuaKpi->map(function (KpiIndividu $kpi) use ($achievementPerId, $periode) {
            $item = $achievementPerId->get($kpi->id);
            $hasilKpi = $item ?? $this->calculator->hitungSatuKpi($kpi, $periode);

            $capaianPeriode = $kpi->capaianTermasukDraft->where('tahun', $periode);

            $penilaian = $capaianPeriode
                ->mapWithKeys(fn (KpiCapaianKuartal $c) => [$this->kunciPenilaian($c) => $this->formatPenilaianCapaian($c, $kpi->karyawan_id, $periode)]);

            $kuartalWajib = $this->calculator->kuartalWajib($kpi->frekuensi, $periode);
            $capaianTerkirim = $capaianPeriode->reject(
                fn (KpiCapaianKuartal $c) => in_array($c->status_penilaian, ['draft', 'belum_dinilai', 'dikembalikan'], true)
            );
            $kuartalTerkirim = collect($kuartalWajib)
                ->filter(function (string $q) use ($kpi, $capaianTerkirim) {
                    if ($kpi->frekuensi === 'Monthly') {
                        return collect($this->calculator->bulanDalamKuartal($q))
                            ->every(fn (int $bulan) => $capaianTerkirim->contains(
                                fn (KpiCapaianKuartal $c) => $c->kuartal === $q && $c->bulan === $bulan
                            ));
                    }

                    return $capaianTerkirim->contains('kuartal', $q);
                })
                ->values()
                ->all();

            return [
                'id' => $kpi->id,
                'no_urut' => $kpi->no_urut,
                'nama' => $kpi->nama,
                'induk' => $kpi->induk,
                'sub' => $kpi->sub,
                'tipe_kpi' => $kpi->tipe_kpi,
                'target' => $kpi->target,
                'satuan_realisasi' => $kpi->satuan_realisasi,
                'satuan_saran' => $kpi->satuanSaran(),
                'satuan_terkunci' => $kpi->satuanTerkunci($periode),
                'data_konsolidasi' => $kpi->data_konsolidasi,
                'bobot' => (float) $kpi->bobot,
                'polaritas' => $kpi->polaritas,
                'polaritas_hitung' => $kpi->polaritasHitung(),
                'tipe_cascade' => $kpi->tipe_cascade,
                'tipe_target_bulanan' => $kpi->tipe_target_bulanan,
                'frekuensi' => $kpi->frekuensi,
                'definisi' => $kpi->definisi,
                'formula_penilaian' => $kpi->formula_penilaian,
                'kriteria_skor_4' => $kpi->kriteria_skor_4,
                'kriteria_skor_3' => $kpi->kriteria_skor_3,
                'kriteria_skor_2' => $kpi->kriteria_skor_2,
                'kriteria_skor_1' => $kpi->kriteria_skor_1,
                'capaian' => $this->capaianDenganDraft($hasilKpi['capaian'], $capaianPeriode, $kpi),
                'achievement' => $hasilKpi['achievement'],
                'kontribusi' => $hasilKpi['kontribusi'],
                'gabungan' => $hasilKpi['gabungan'],
                'kuartal_wajib' => $kuartalWajib,
                'kuartal_terkirim' => $kuartalTerkirim,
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
            'kirim' => $this->ringkasanKirim($nik, $periode),
        ]);
    }

    /** Port getDetailKpiIndividu.php -- detail read-only 1 KPI, JSON. */
    public function show(Request $request, KpiIndividu $kpi): JsonResponse
    {
        if ($kpi->karyawan_id !== $request->user()->nik) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI tidak ditemukan'], 404);
        }

        $periode = (int) $request->query('periode', now()->year);
        $kpi->load([
            'capaianKuartal' => fn ($q) => $q->withoutGlobalScope('terkirim')->where('tahun', $periode),
            'capaianTermasukDraft.dokumen',
        ]);
        $hasil = $this->calculator->hitungSatuKpi($kpi, $periode);

        $dokumen = $kpi->capaianTermasukDraft
            ->where('tahun', $periode)
            ->mapWithKeys(fn (KpiCapaianKuartal $c) => [$this->kunciPenilaian($c) => [
                'files' => $c->namaFileDokumen(),
                'tanggal_upload' => $c->tanggal_upload,
            ]]);

        $penilaian = $kpi->capaianTermasukDraft
            ->where('tahun', $periode)
            ->mapWithKeys(fn (KpiCapaianKuartal $c) => [$this->kunciPenilaian($c) => $this->formatPenilaianCapaian($c, $kpi->karyawan_id, $periode)]);

        return response()->json([
            'pesan' => 'berhasil',
            'kpi' => $kpi,
            'capaian' => $this->capaianDenganDraft($hasil['capaian'], $kpi->capaianTermasukDraft->where('tahun', $periode), $kpi),
            'achievement' => $hasil['achievement'],
            'kontribusi' => $hasil['kontribusi'],
            'gabungan' => $hasil['gabungan'],
            'satuan_saran' => $kpi->satuanSaran(),
            'satuan_terkunci' => $kpi->satuanTerkunci($periode),
            'dokumen' => $dokumen,
            'kuartal_wajib' => $this->calculator->kuartalWajib($kpi->frekuensi, $periode),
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

                $pesan = $request->cekCapBobot($nik, (int) $validated['periode'], $request->bobotDiajukan());
                if ($pesan) {
                    return ['error' => $pesan];
                }

                return $request->buatKpi($nik, 'menunggu_atasan');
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
        if ($kpi->status_approval === 'aktif') {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI yang sudah disetujui tidak bisa diedit sendiri. Hubungi admin untuk perubahan, sertakan alasannya.'], 422);
        }

        if (in_array($kpi->status_approval, ['menunggu_atasan_2', 'menunggu_admin'], true)) {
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
     * Impor pengajuan KPI milik sendiri dari file formulir Excel resmi HR (.xlsx).
     *
     * Sama seperti store(), endpoint ini murni self-service untuk NIK user yang sedang login
     * (termasuk jika akunnya admin): hanya sheet milik NIK sendiri yang dibaca, baris non-KPI
     * Wajib masuk status 'menunggu_atasan', sedangkan KPI Wajib tetap 'aktif'.
     */
    public function imporExcel(Request $request, KpiExcelParser $parser): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:2048'],
            'konfirmasi' => ['nullable', 'in:0,1'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx) terlebih dahulu.',
            'file.file' => 'File tidak valid.',
            'file.mimes' => 'Format file harus Excel (.xlsx).',
            'file.max' => 'Ukuran file maksimal 2 MB.',
            'konfirmasi.in' => 'Parameter konfirmasi tidak valid.',
        ]);

        $konfirmasi = (int) $request->input('konfirmasi', 0) === 1;
        $nikLogin = $request->user()->nik;
        $lokasiFile = $request->file('file')->getRealPath();

        $spreadsheet = null;
        try {
            $reader = new Xlsx();
            if (! $lokasiFile || ! $reader->canRead($lokasiFile)) {
                return response()->json([
                    'pesan' => 'gagal',
                    'error' => 'File Excel tidak dapat dibaca. Pastikan file berformat .xlsx yang valid.',
                ], 422);
            }

            $spreadsheet = $reader->load($lokasiFile);
            $cocok = $parser->cariSheetUntukNik($spreadsheet, $nikLogin);

            if ($cocok === null) {
                return response()->json([
                    'pesan' => 'gagal',
                    'error' => 'NIK di file tidak sesuai akun Anda',
                ], 422);
            }

            if ($cocok['format'] === null) {
                return response()->json([
                    'pesan' => 'gagal',
                    'error' => 'Format formulir KPI di file Excel tidak dikenali. Pastikan menggunakan template formulir KPI Individu resmi HR.',
                ], 422);
            }

            $hasil = $parser->parseSheet($cocok['sheet'], $cocok['format'], nikOverride: $nikLogin, cekDatabase: false);
        } catch (\Throwable) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'File Excel tidak dapat dibaca. Pastikan file berformat .xlsx dan tidak rusak.',
            ], 422);
        } finally {
            $spreadsheet?->disconnectWorksheets();
        }

        if ($hasil['error'] !== null) {
            return response()->json(['pesan' => 'gagal', 'error' => $hasil['error']], 422);
        }

        if ($hasil['baris'] === []) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => 'Tidak ada baris KPI yang dapat diimpor dari sheet Anda.',
            ], 422);
        }

        $periode = (int) $hasil['periode'];

        if (KpiIndividu::where('karyawan_id', $nikLogin)->where('periode', $periode)->exists()) {
            return response()->json([
                'pesan' => 'gagal',
                'error' => "Anda sudah punya KPI periode {$periode}. Hapus dulu atau ubah manual / hubungi admin.",
            ], 422);
        }

        $totalBobot = round(array_sum(array_map(
            fn (array $b): float => ($b['sub'] ?? null) === 'KPI Wajib' ? 0.0 : (float) $b['bobot'],
            $hasil['baris']
        )), 2);

        $jumlahKpi = KpiIndividu::jumlahKpiUtama(array_map(
            fn (array $b): object => (object) [
                'sub' => $b['sub'] ?? null,
                'nama' => $b['nama'] ?? null,
                'induk' => $b['induk'] ?? null,
            ],
            $hasil['baris']
        ));

        if (! $konfirmasi) {
            $pesanCap = (new SimpanKpiIndividuRequest)->cekCapBobot($nikLogin, $periode, $totalBobot);
            if ($pesanCap !== null) {
                return response()->json([
                    'pesan' => 'gagal',
                    'error' => $pesanCap,
                    'errors' => ['bobot' => [$pesanCap]],
                ], 422);
            }

            $warning = $hasil['warning'];
            foreach ($hasil['baris'] as $b) {
                $pesanLaba = BobotLabaBersih::pesanKetidaksesuaian($b['nama'] ?? null, (float) $b['bobot'], $request->user()->jabatan, $nikLogin);
                if ($pesanLaba !== null) {
                    $warning[] = $pesanLaba;
                }
            }
            if ($totalBobot < 100) {
                $bobotTeks = rtrim(rtrim(number_format($totalBobot, 2, '.', ''), '0'), '.');
                $warning[] = "Total bobot {$bobotTeks}% (belum 100%)";
            }

            return response()->json([
                'pesan' => 'ok',
                'periode' => $periode,
                'jumlah_kpi' => $jumlahKpi,
                'total_bobot' => $totalBobot,
                'warning' => $warning,
                'daftar' => array_map(fn (array $b): array => [
                    'no_urut' => $b['no_urut'],
                    'nama' => $b['nama'],
                    'sub' => $b['sub'],
                    'bobot' => (float) $b['bobot'],
                    'frekuensi' => $b['frekuensi'],
                ], $hasil['baris']),
            ]);
        }

        $barisSiapSimpan = array_map(function (array $baris) use ($nikLogin): array {
            $baris['karyawan_id'] = $nikLogin;
            $baris['status_approval'] = ($baris['sub'] ?? null) === 'KPI Wajib'
                ? 'aktif'
                : 'menunggu_atasan';

            return $baris;
        }, $hasil['baris']);

        $hasilTransaksi = DB::transaction(function () use ($nikLogin, $periode, $totalBobot, $barisSiapSimpan) {
            // Lock baris KPI existing milik karyawan+periode ini sebelum cek duplikat & cap 100%,
            // mengikuti pola store() agar dua submit bersamaan tidak lolos cek secara paralel.
            $existing = KpiIndividu::where('karyawan_id', $nikLogin)
                ->where('periode', $periode)
                ->lockForUpdate()
                ->get();

            if ($existing->isNotEmpty()) {
                return [
                    'error' => "Anda sudah punya KPI periode {$periode}. Hapus dulu atau ubah manual / hubungi admin.",
                ];
            }

            $pesanCap = (new SimpanKpiIndividuRequest)->cekCapBobot($nikLogin, $periode, $totalBobot);
            if ($pesanCap !== null) {
                return [
                    'error' => $pesanCap,
                    'errors' => ['bobot' => [$pesanCap]],
                ];
            }

            foreach ($barisSiapSimpan as $baris) {
                KpiIndividu::create($baris);
            }

            return ['jumlah' => count($barisSiapSimpan)];
        });

        if (isset($hasilTransaksi['error'])) {
            $payload = ['pesan' => 'gagal', 'error' => $hasilTransaksi['error']];
            if (isset($hasilTransaksi['errors'])) {
                $payload['errors'] = $hasilTransaksi['errors'];
            }

            return response()->json($payload, 422);
        }

        return response()->json([
            'pesan' => 'berhasil',
            'jumlah' => $hasilTransaksi['jumlah'],
            'jumlah_kpi' => $jumlahKpi,
        ]);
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

        if (! $isAdmin && ! in_array($kpi->status_approval, ['menunggu_atasan', 'ditolak', 'revisi'], true)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI ini sudah diproses atasan/admin, tidak bisa dihapus sendiri.'], 422);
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

        if ($kpi->status_approval !== 'aktif' || $kpi->sub === 'KPI Wajib') {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI ini belum bisa diisi evidence.'], 422);
        }

        if ($kpi->frekuensi !== 'Monthly' && ! empty($validated['bulan'])) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI ini tidak diisi per bulan.'], 422);
        }

        if ($kpi->frekuensi === 'Monthly' && (empty($validated['bulan']) || ! in_array((int) $validated['bulan'], $this->calculator->bulanDalamKuartal($validated['kuartal']), true))) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Pilih bulan yang sesuai dengan triwulannya.'], 422);
        }

        if ($kpi->frekuensi === 'Monthly' && (($validated['persentase_capaian'] ?? null) === null || ($validated['klaim_skor'] ?? null) === null)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI bulanan wajib mengisi persentase capaian.'], 422);
        }

        if (! in_array($validated['kuartal'], $this->calculator->kuartalWajib($kpi->frekuensi, (int) $validated['tahun']), true)) {
            return response()->json(['pesan' => 'gagal', 'error' => 'KPI ini hanya diisi sekali (Tahunan).'], 422);
        }

        $pakaiRealisasi = $kpi->frekuensi !== 'Monthly' && ($validated['realisasi'] ?? null) !== null;

        // Dibungkus transaction krn multi-write (capaian + hapus/ganti dokumen) -- kalau
        // upload file kedua gagal di tengah loop, capaian jgn sampai ter-commit dgn dokumen
        // cuma separuh terganti.
        $dibuang = [];
        $capaian = DB::transaction(function () use ($request, $kpi, $validated, $nik, $pakaiRealisasi, &$dibuang) {
            $kpi = KpiIndividu::whereKey($kpi->id)->lockForUpdate()->first();

            // dicek di dalam transaksi + lock, supaya tidak bisa menimpa baris yang barusan dikirim
            $existing = $kpi->capaianTermasukDraft()
                ->where('kuartal', $validated['kuartal'])
                ->where('tahun', $validated['tahun'])
                ->where('bulan', $validated['bulan'] ?? null)
                ->lockForUpdate()->first();

            if ($existing && ! in_array($existing->status_penilaian, ['draft', 'belum_dinilai', 'dikembalikan'], true)) {
                return null;
            }

            // hanya nama file milik baris ini yang boleh dihapus
            $dokumenLama = collect($existing?->namaFileDokumen() ?? []);
            $hapus = $dokumenLama->intersect($validated['hapus_dokumen'] ?? [])->values();
            $baru = $request->file('dokumen_pendukung') ?? [];
            $jumlah = $dokumenLama->count() - $hapus->count() + count($baru);
            if ($jumlah < 1 || $jumlah > 10) {
                return $jumlah < 1 ? 'Sisakan atau upload minimal 1 dokumen pendukung.' : 'Maksimum 10 dokumen pendukung per triwulan.';
            }

            if ($pakaiRealisasi && ! $kpi->satuanTerkunci()) {
                $kpi->update(['satuan_realisasi' => trim((string) $validated['satuan_realisasi'])]);
            }

            $targetAngka = $pakaiRealisasi ? (float) $validated['target_angka'] : null;
            $realisasi = $pakaiRealisasi ? (float) $validated['realisasi'] : null;
            $persen = $pakaiRealisasi
                ? KpiIndividu::hitungPersentaseRealisasi($targetAngka, $realisasi, $kpi->polaritasHitung(), $kpi->target)
                : $validated['persentase_capaian'];
            $klaimSkor = $pakaiRealisasi
                ? ($persen !== null ? KpiIndividu::skorDariPersentase($persen) : null)
                : $validated['klaim_skor'];

            // WAJIB tanpa scope: bulan NULL lolos unique index, jadi bisa tercipta baris ganda
            $capaian = KpiCapaianKuartal::withoutGlobalScope('terkirim')->updateOrCreate(
                [
                    'kpi_individu_id' => $kpi->id,
                    'kuartal' => $validated['kuartal'],
                    'tahun' => $validated['tahun'],
                    'bulan' => $validated['bulan'] ?? null,
                ],
                [
                    'target_angka' => $targetAngka,
                    'realisasi' => $realisasi,
                    'persentase_capaian' => $persen,
                    'tanggal_upload' => now(),
                    'diupload_oleh' => $nik,
                    'klaim_skor' => $klaimSkor,
                    'catatan_karyawan' => $validated['catatan_karyawan'] ?? null,
                    'status_penilaian' => 'draft',
                    'skor_final' => null,
                    'dinilai_oleh' => null,
                    'disetujui_oleh' => null,
                ]
            );

            // Dokumen lama tetap ada kecuali dipilih untuk dihapus; upload baru menambah.
            if ($hapus->isNotEmpty() || $baru) {
                // data lama sebelum multi-file: pindahkan ke tabel dokumen dulu
                if ($capaian->dokumen->isEmpty() && $capaian->dokumen_pendukung) {
                    $capaian->dokumen()->create(['nama_file' => $capaian->dokumen_pendukung, 'urutan' => 1]);
                }
                $capaian->update(['dokumen_pendukung' => null]);

                // dihitung SEBELUM menghapus, supaya file baru tidak memakai nama file yang sedang dibuang
                $urutan = (int) $capaian->dokumen()->max('urutan');
                $capaian->dokumen()->whereIn('nama_file', $hapus)->delete();

                $labelPeriode = $validated['kuartal'].(isset($validated['bulan']) ? '-B'.$validated['bulan'] : '');
                foreach ($baru as $file) {
                    $urutan++;
                    $namaFile = "{$validated['tahun']}_{$nik}_{$kpi->id}_{$labelPeriode}_{$urutan}.{$file->getClientOriginalExtension()}";
                    $file->storeAs('fileKpiIndividu', $namaFile, 'public');

                    $capaian->dokumen()->create(['nama_file' => $namaFile, 'urutan' => $urutan]);
                }
                $dibuang = $hapus->all();
            }

            return $capaian;
        });

        if (! $capaian) {
            return response()->json(['pesan' => 'gagal', 'error' => 'Evidence ini sudah dikirim ke atasan dan tidak bisa diubah lagi.'], 422);
        }
        if (is_string($capaian)) {
            return response()->json(['pesan' => 'gagal', 'error' => $capaian], 422);
        }

        // file fisik dibuang setelah transaksi berhasil
        foreach ($dibuang as $nama) {
            Storage::disk('public')->delete('fileKpiIndividu/'.$nama);
        }

        $kpi->refresh()->load([
            'capaianKuartal' => fn ($q) => $q->withoutGlobalScope('terkirim')->where('tahun', (int) $validated['tahun'])->with('dokumen'),
            'capaianTermasukDraft',
        ]);
        $satuKpi = $this->calculator->hitungSatuKpi($kpi, (int) $validated['tahun']);
        $total = $this->calculator->hitungTotalKaryawan($nik, (int) $validated['tahun']);

        $penilaian = $kpi->capaianTermasukDraft
            ->where('tahun', (int) $validated['tahun'])
            ->mapWithKeys(fn (KpiCapaianKuartal $c) => [$this->kunciPenilaian($c) => $this->formatPenilaianCapaian($c, $nik, (int) $validated['tahun'])]);

        return response()->json([
            'pesan' => 'berhasil',
            'kpi_id' => $kpi->id,
            'capaian' => $this->capaianDenganDraft($satuKpi['capaian'], $kpi->capaianTermasukDraft->where('tahun', (int) $validated['tahun']), $kpi),
            'achievement' => $satuKpi['achievement'],
            'kontribusi' => $satuKpi['kontribusi'],
            'gabungan' => $satuKpi['gabungan'],
            'total_bobot' => $total['total_bobot'],
            'total_pencapaian' => $total['total_pencapaian'],
            'kuartal_wajib' => $this->calculator->kuartalWajib($kpi->frekuensi, (int) $validated['tahun']),
            'penilaian' => $penilaian,
        ]);
    }

    /**
     * Tampilan bar milik karyawan: kuartal yang masih draft/dikembalikan langsung menampilkan
     * persentasenya (tanpa menunggu dikirim). Hanya tampilan -- skor/kontribusi tetap dari
     * calculator yang mengabaikan draft. KPI Monthly dilewati (persen kuartal dari beberapa bulan).
     */
    private function capaianDenganDraft(array $capaian, $capaianPeriode, KpiIndividu $kpi): array
    {
        if ($kpi->frekuensi === 'Monthly') {
            return $capaian;
        }

        foreach ($capaianPeriode as $c) {
            if (in_array($c->status_penilaian, ['draft', 'dikembalikan'], true)
                && $c->persentase_capaian !== null
                && ($capaian[$c->kuartal] ?? null) === null) {
                $capaian[$c->kuartal] = (float) $c->persentase_capaian;
            }
        }

        return $capaian;
    }

    /** Per kuartal yang punya draft: apa yang akan dikirim & KPI mana yang masih kosong. */
    private function ringkasanKirim(string $nik, int $periode): array
    {
        $kpiList = KpiIndividu::tanpaBarisJudul(
            KpiIndividu::with(['capaianTermasukDraft' => fn ($q) => $q->where('tahun', $periode)])
                ->untukKaryawanPeriode($nik, $periode)->aktif()->urutNoUrut()->orderBy('id')->get()
                ->reject(fn (KpiIndividu $k) => $k->sub === 'KPI Wajib')
        );

        $hasil = [];
        foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $q) {
            $draft = $kpiList->flatMap->capaianTermasukDraft->where('kuartal', $q)->where('status_penilaian', 'draft');
            if ($draft->isEmpty()) {
                continue;
            }

            $wajib = $kpiList->filter(fn (KpiIndividu $k) => in_array($q, $this->calculator->kuartalWajib($k->frekuensi, $periode), true));

            $belum = $wajib->reject(fn (KpiIndividu $k) => $k->capaianTermasukDraft->contains('kuartal', $q));
            $jumlahWajib = KpiIndividu::jumlahKpiUtama($wajib);

            $hasil[$q] = [
                'ids' => $draft->pluck('id')->values()->all(),
                'jumlah_wajib' => $jumlahWajib,
                'jumlah_lengkap' => $jumlahWajib - KpiIndividu::jumlahKpiUtama($belum),
                'kurang' => $belum->pluck('nama')->values()->all(),
            ];
        }

        return $hasil;
    }

    public function kirimCapaian(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kuartal' => ['required', 'in:Q1,Q2,Q3,Q4'],
            'tahun' => ['required', 'digits:4'],
        ]);
        $nik = $request->user()->nik;

        $error = DB::transaction(function () use ($validated, $nik) {
            // lock dulu, supaya simpan/hapus draft yang bersamaan antre
            KpiCapaianKuartal::withoutGlobalScope('terkirim')
                ->whereHas('kpiIndividu', fn ($q) => $q->where('karyawan_id', $nik))
                ->where('tahun', $validated['tahun'])->where('kuartal', $validated['kuartal'])
                ->lockForUpdate()->get();

            $ringkas = $this->ringkasanKirim($nik, (int) $validated['tahun'])[$validated['kuartal']] ?? null;

            if (! $ringkas) {
                return 'Tidak ada evidence tersimpan yang bisa dikirim.';
            }
            if ($ringkas['kurang']) {
                return 'Lengkapi dulu evidence untuk: '.implode(', ', $ringkas['kurang']);
            }

            KpiCapaianKuartal::withoutGlobalScope('terkirim')
                ->whereIn('id', $ringkas['ids'])->where('status_penilaian', 'draft')
                ->update([
                    'status_penilaian' => 'menunggu_atasan_1',
                    'tanggal_upload' => now(),
                    'catatan_pengembalian' => null,
                    'dikembalikan_oleh' => null,
                ]);

            return null;
        });

        return $error
            ? response()->json(['pesan' => 'gagal', 'error' => $error], 422)
            : response()->json(['pesan' => 'berhasil']);
    }

    public function hapusDraftCapaian(Request $request, int $capaianId): JsonResponse
    {
        return DB::transaction(function () use ($request, $capaianId) {
            $capaian = KpiCapaianKuartal::withoutGlobalScope('terkirim')
                ->whereHas('kpiIndividu', fn ($q) => $q->where('karyawan_id', $request->user()->nik))
                ->lockForUpdate()->find($capaianId);

            if (! $capaian) {
                return response()->json(['pesan' => 'gagal', 'error' => 'Evidence tidak ditemukan'], 404);
            }
            if ($capaian->status_penilaian !== 'draft') {
                return response()->json(['pesan' => 'gagal', 'error' => 'Evidence yang sudah dikirim tidak bisa dihapus.'], 422);
            }
            // menghapus baris ikut menghapus riwayat approval (cascade)
            if (KpiRiwayatApproval::where('kpi_capaian_kuartal_id', $capaian->id)->exists()) {
                return response()->json(['pesan' => 'gagal', 'error' => 'Evidence ini pernah dikembalikan, jadi hanya bisa diganti.'], 422);
            }

            foreach ($capaian->namaFileDokumen() as $file) {
                Storage::disk('public')->delete('fileKpiIndividu/'.$file);
            }
            $capaian->delete();

            return response()->json(['pesan' => 'berhasil']);
        });
    }
}
