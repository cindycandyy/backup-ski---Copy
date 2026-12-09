<?php

namespace App\Console\Commands;

use App\Models\KpiIndividu;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Import KPI Individu dari formulir Excel resmi HR (1 sheet = 1 karyawan, 3 section per sheet:
 * KPI CASCADE / KPI STRATEGIS UNIT / KPI WAJIB). Ditulis khusus untuk struktur file "Formulir
 * KPI Individu - Departemen Administrasi Keuangan.xlsx" -- 3 file Excel lain yang beredar (tanpa
 * NIK, tanpa pemisahan section, atau format matriks VAM) TIDAK cocok dengan parser ini.
 *
 * Field yang tidak punya padanan langsung di Excel (tipe_validitas, tipe_cascade,
 * tipe_target_bulanan) dipetakan sesuai keputusan yang sudah dikonfirmasi manual ke HR/user,
 * BUKAN tebakan otomatis -- lihat komentar tiap konstanta MAPPING_* di bawah.
 */
class ImportKpiIndividuExcel extends Command
{
    protected $signature = 'kpi:import-excel
        {file : Path ke file .xlsx (formulir KPI per-jabatan, 1 sheet = 1 karyawan)}
        {--dry-run : Tampilkan preview lengkap tanpa insert}
        {--format=section : "section" (3 section Cascade/Strategis Unit/Wajib, kolom A-Q, spt Administrasi Keuangan), "flat" (1 section polos "KPI 2026", kolom geser 1 ke kiri A-M, tanpa KPI Wajib, spt Outbond Logistik & Daan-Inbound), "section-flat" (section spt Cascade/Strategis Unit/Wajib/Operasional TAPI kolom di posisi flat A-L, spt Riset & Pengembangan/SPM PPM/Hukum & Tata Kelola), atau "matriks-vam" (section spt "section" TAPI kolom Frekuensi di I bukan J krn ada kolom Data Konsolidasi/Producer sisipan, Target di L, skor 4-1 di M-P, spt Dept. SDM & Tata Kelola)}
        {--nik-override=* : Isi NIK utk sheet yg NIK-nya kosong di Excel, format "Nama Sheet=NIK" (bisa diulang utk beberapa sheet)}
        {--skip-sheet=* : Lewati sheet tertentu dari import (mis. data Excel-nya bermasalah/perlu dikonfirmasi HR dulu), isi nama sheet persis, bisa diulang}
        {--stop-before-row=* : Berhenti parsing SEBELUM baris tertentu di sheet tsb (mis. blok KPI di bawahnya salah tempel dari sheet lain), format "Nama Sheet=NomorBaris", bisa diulang}
        {--start-row=* : Mulai parsing DARI baris tertentu di sheet tsb (default 10; mis. sheet yg header-nya naik 3 baris krn tanpa baris Nama/NIK/Jabatan), format "Nama Sheet=NomorBaris", bisa diulang}';

    protected $description = 'Import KPI Individu dari formulir Excel HR (--format=section utk Cascade/Strategis Unit/Wajib, --format=flat utk 1 section polos)';

    private const SECTION_CASCADE = 'KPI CASCADE';

    private const SECTION_STRATEGIS = 'KPI STRATEGIS UNIT';

    private const SECTION_WAJIB = 'KPI WAJIB';

    /** Varian nama section WAJIB di file yg lebih baru (Riset & Pengembangan, SPM PPM,
     *  Hukum & Tata Kelola) -- isinya identik dgn SECTION_WAJIB, cuma judulnya beda. */
    private const SECTION_WAJIB_ALT = 'KPI WAJIB / PBI ±10%';

    /** Section baru khusus format section-flat (SPM PPM, Hukum & Tata Kelola) -- dikonfirmasi
     *  user: diperlakukan sama persis spt KPI STRATEGIS UNIT (individual, tidak diturunkan). */
    private const SECTION_OPERASIONAL = 'KPI OPERASIONAL';

    /** Section satu-satunya di 2 sheet SVP ATM/TAR (Riset & Pengembangan) -- tidak ada
     *  pemisahan Cascade/Strategis/Wajib sama sekali. Dikonfirmasi user: masukin apa adanya,
     *  diperlakukan spt KPI STRATEGIS UNIT (individual, tidak diturunkan). KPI Wajib sheet ini
     *  ditambahkan manual terpisah krn sheetnya sendiri tidak punya section KPI Wajib. */
    private const SECTION_KINERJA = 'KPI KINERJA';

    /** Baris penjumlahan section WAJIB (isi kolom Bobot cuma formula =SUM(...), bukan data) --
     *  dilewati spt section header, bukan diproses jadi baris KPI. */
    private const SENTINEL_SUBTOTAL = 'SUB TOTAL KPI';

    /** Satu-satunya section di format flat (Outbond Logistik, Daan-Inbound) -- baris header
     *  itu sendiri diabaikan sbg data, tapi tidak menandai section lain spt format section. */
    private const SECTION_FLAT = 'KPI 2026';

    /** Dikonfirmasi user: format flat tidak punya pemisahan section, semua baris jadi generik. */
    private const MAPPING_FLAT = ['tipe_kpi' => 'Teknis Unit Kerja', 'sub' => 'KPI 2026', 'tipe_cascade' => 'Direct'];

    /** Dikonfirmasi user: tiap section Excel dipetakan ke tipe_kpi + sub + tipe_cascade tetap. */
    private const MAPPING_SECTION = [
        self::SECTION_CASCADE => ['tipe_kpi' => 'Teknis Unit Kerja', 'sub' => 'KPI Cascade', 'tipe_cascade' => 'Parent Cascading'],
        self::SECTION_STRATEGIS => ['tipe_kpi' => 'Teknis Individu', 'sub' => 'KPI Strategis Unit', 'tipe_cascade' => 'Direct'],
        self::SECTION_WAJIB => ['tipe_kpi' => 'Kepemimpinan', 'sub' => 'KPI Wajib', 'tipe_cascade' => 'Direct'],
        self::SECTION_WAJIB_ALT => ['tipe_kpi' => 'Kepemimpinan', 'sub' => 'KPI Wajib', 'tipe_cascade' => 'Direct'],
        self::SECTION_OPERASIONAL => ['tipe_kpi' => 'Teknis Individu', 'sub' => 'KPI Operasional', 'tipe_cascade' => 'Direct'],
        self::SECTION_KINERJA => ['tipe_kpi' => 'Teknis Individu', 'sub' => 'KPI Strategis Unit', 'tipe_cascade' => 'Direct'],
    ];

    /** Section mana saja yg baris datanya diproses lewat parseBarisWajib() (kolom D/E/F,
     *  tanpa bobot/target/formula) -- SECTION_WAJIB & alias-nya, sama di format section maupun
     *  section-flat krn section WAJIB memang tidak ikut geseran kolom format flat. */
    private const SECTION_WAJIB_SEMUA = [self::SECTION_WAJIB, self::SECTION_WAJIB_ALT];

    private const MAPPING_FREKUENSI = [
        'TAHUNAN' => 'Yearly',
        'BULANAN' => 'Quarterly',
        'TRIWULANAN' => 'Quarterly',
        'SEMESTERAN' => 'Semesteran',
    ];

    /** Baris footer setelah section WAJIB -- sentinel utk stop parsing, bukan data KPI. */
    private const SENTINEL_FOOTER = ['DITETAPKAN TANGGAL', 'KARYAWAN YANG DINILAI', 'NAMA', 'JABATAN'];

    public function handle(): int
    {
        $path = $this->argument('file');

        if (! is_readable($path)) {
            $this->error("File tidak ditemukan atau tidak bisa dibaca: {$path}");

            return self::FAILURE;
        }

        $format = $this->option('format');

        if (! in_array($format, ['section', 'flat', 'section-flat', 'matriks-vam'], true)) {
            $this->error("Format tidak dikenali: '{$format}'. Gunakan 'section', 'flat', 'section-flat', atau 'matriks-vam'.");

            return self::FAILURE;
        }

        $nikOverride = [];
        foreach ($this->option('nik-override') as $entri) {
            [$namaSheet, $nik] = array_pad(explode('=', $entri, 2), 2, null);
            if ($namaSheet === null || $nik === null) {
                $this->error("Format --nik-override tidak valid: '{$entri}'. Gunakan \"Nama Sheet=NIK\".");

                return self::FAILURE;
            }
            $nikOverride[trim($namaSheet)] = trim($nik);
        }

        $sheetDilewati = $this->option('skip-sheet');

        $stopBeforeRow = [];
        foreach ($this->option('stop-before-row') as $entri) {
            [$namaSheet, $baris] = array_pad(explode('=', $entri, 2), 2, null);
            if ($namaSheet === null || ! is_numeric($baris)) {
                $this->error("Format --stop-before-row tidak valid: '{$entri}'. Gunakan \"Nama Sheet=NomorBaris\".");

                return self::FAILURE;
            }
            $stopBeforeRow[trim($namaSheet)] = (int) $baris;
        }

        $startRow = [];
        foreach ($this->option('start-row') as $entri) {
            [$namaSheet, $baris] = array_pad(explode('=', $entri, 2), 2, null);
            if ($namaSheet === null || ! is_numeric($baris)) {
                $this->error("Format --start-row tidak valid: '{$entri}'. Gunakan \"Nama Sheet=NomorBaris\".");

                return self::FAILURE;
            }
            $startRow[trim($namaSheet)] = (int) $baris;
        }

        $spreadsheet = IOFactory::load($path);
        $hasil = collect();

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            if (in_array($sheet->getTitle(), $sheetDilewati, true)) {
                continue;
            }

            $hasil->push($this->parseSheet(
                $sheet,
                $format,
                $nikOverride[$sheet->getTitle()] ?? null,
                $stopBeforeRow[$sheet->getTitle()] ?? null,
                $startRow[$sheet->getTitle()] ?? 10
            ));
        }

        $this->tampilkanRingkasan($hasil);

        if ($this->option('dry-run')) {
            $this->info('Dry run selesai, tidak ada yang disimpan.');

            return self::SUCCESS;
        }

        if (! $this->confirm('Lanjutkan import ke database?', true)) {
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        $diimport = 0;
        $dilewatiDuplikat = 0;
        $dilewatiNikTidakKetemu = 0;

        foreach ($hasil as $sheetHasil) {
            if ($sheetHasil['error']) {
                $dilewatiNikTidakKetemu++;

                continue;
            }

            if ($sheetHasil['sudah_ada']) {
                $dilewatiDuplikat++;

                continue;
            }

            DB::transaction(function () use ($sheetHasil) {
                foreach ($sheetHasil['baris'] as $baris) {
                    KpiIndividu::create($baris);
                }
            });

            $diimport++;
        }

        $this->newLine();
        $this->info("Import selesai: {$diimport} karyawan berhasil, {$dilewatiDuplikat} dilewati (sudah ada), {$dilewatiNikTidakKetemu} dilewati (NIK tidak ketemu).");

        return self::SUCCESS;
    }

    /**
     * @return array{
     *     nama_excel: string, nik_mentah: string, nik: ?string, error: ?string,
     *     sudah_ada: bool, periode: ?int, baris: array<int, array<string, mixed>>,
     *     warning: array<int, string>, total_bobot: float,
     * }
     */
    private function parseSheet(Worksheet $sheet, string $format, ?string $nikOverride = null, ?int $stopBeforeRow = null, int $startRow = 10): array
    {
        if ($format === 'flat') {
            // Format flat: "Nama / NIK" digabung 1 sel C4 (kadang tanpa NIK sama sekali,
            // mis. "SRI SUGIARTI" polos), beda dari format section yg C4/D4 terpisah.
            $c4 = trim((string) $sheet->getCell('C4')->getValue());
            $bagian = array_map('trim', explode('/', $c4));
            $namaExcel = $bagian[0] ?? '';
            $nikMentah = $bagian[1] ?? '';
        } else {
            // format 'section' & 'section-flat' sama-sama pakai C4/D4 terpisah utk nama/NIK --
            // cuma posisi kolom baris KPI (A-Q vs A-L) yg beda, ditangani di bawah.
            // format 'matriks-vam' juga pakai C4/D4 spt 'section', kolom baris KPI-nya saja yg beda.
            $namaExcel = trim((string) $sheet->getCell('C4')->getValue());
            $namaExcel = ltrim($namaExcel, ": \t");
            $nikMentah = trim((string) $sheet->getCell('D4')->getValue());
            $nikMentah = ltrim($nikMentah, "/ \t");

            // Fallback: sebagian form section (mis. file SPI) menggabung "Nama / NIK" dlm
            // 1 sel C4 spt format flat, D4 dibiarkan kosong -- kalau D4 kosong tapi C4
            // mengandung "/", pecah dari situ (sama spt logic format flat di atas).
            if ($nikMentah === '' && str_contains($namaExcel, '/')) {
                $bagian = array_map('trim', explode('/', $namaExcel));
                $namaExcel = $bagian[0];
                $nikMentah = $bagian[1] ?? '';
            }
        }

        $nik = $nikOverride !== null
            ? strtoupper(str_replace(['.', ' '], '', $nikOverride))
            : strtoupper(str_replace(['.', ' '], '', $nikMentah));

        $periode = $this->ambilPeriode($sheet);

        $hasil = [
            'sheet' => $sheet->getTitle(),
            'nama_excel' => $namaExcel,
            'nik_mentah' => $nikMentah,
            'nik' => $nik ?: null,
            'error' => null,
            'sudah_ada' => false,
            'periode' => $periode,
            'baris' => [],
            'warning' => [],
            'total_bobot' => 0.0,
        ];

        if ($nik === '') {
            $hasil['error'] = 'NIK kosong di Excel';

            return $hasil;
        }

        if (! User::where('nik', $nik)->exists()) {
            $hasil['error'] = "NIK '{$nik}' (mentah: '{$nikMentah}') tidak ditemukan di tabel users";

            return $hasil;
        }

        if (KpiIndividu::where('karyawan_id', $nik)->where('periode', $periode)->exists()) {
            $hasil['sudah_ada'] = true;

            return $hasil;
        }

        $section = $format === 'flat' ? self::SECTION_FLAT : null;
        $noUrutTerakhir = '';
        $induk = null;
        $maxRow = $sheet->getHighestRow();
        $adaSectionTerdeteksi = false;

        for ($row = $startRow; $row <= $maxRow; $row++) {
            if ($stopBeforeRow !== null && $row >= $stopBeforeRow) {
                break;
            }

            $kolomB = trim((string) $sheet->getCell("B{$row}")->getValue());
            $kolomBUpper = strtoupper($kolomB);

            if (in_array($format, ['section', 'section-flat', 'matriks-vam'], true) && isset(self::MAPPING_SECTION[$kolomBUpper])) {
                $section = $kolomBUpper;
                $adaSectionTerdeteksi = true;

                continue;
            }

            if ($format === 'flat' && $kolomBUpper === self::SECTION_FLAT) {
                continue;
            }

            // Baris penjumlahan ("SUB TOTAL KPI") & sub-judul perspektif (mis. "PERSPEKTIF
            // FINANCIAL") di format section-flat -- bukan section baru, bukan data KPI,
            // cukup dilewati (section aktif tidak berubah).
            if ($format === 'section-flat' && ($kolomBUpper === self::SENTINEL_SUBTOTAL || str_starts_with($kolomBUpper, 'PERSPEKTIF'))) {
                continue;
            }

            if (in_array($kolomBUpper, self::SENTINEL_FOOTER, true)) {
                break;
            }

            if ($kolomB === '' || $section === null) {
                continue;
            }

            $baris = in_array($section, self::SECTION_WAJIB_SEMUA, true)
                ? $this->parseBarisWajib($sheet, $row, $nik, $periode, $noUrutTerakhir)
                : ($format === 'flat'
                    ? $this->parseBarisKpiFlat($sheet, $row, $nik, $periode, $noUrutTerakhir)
                    : ($format === 'section-flat'
                        ? $this->parseBarisKpiFlat($sheet, $row, $nik, $periode, $noUrutTerakhir, $section)
                        : ($format === 'matriks-vam'
                            ? $this->parseBarisKpiMatriksVam($sheet, $row, $section, $nik, $periode, $noUrutTerakhir)
                            : $this->parseBarisKpi($sheet, $row, $section, $nik, $periode, $noUrutTerakhir))));

            if ($baris === null) {
                continue;
            }

            $noUrutTerakhir = $baris['no_urut'];

            if (isset($baris['_warning'])) {
                $hasil['warning'][] = $baris['_warning'];

                continue;
            }

            // Baris "induk" kelompok (mis. "5 Manajemen Risiko Perusahaan", "Sustainable
            // Financial Position") -- cuma judul, bobot & target sebenarnya ada di sub-baris
            // huruf a/b/c di bawahnya. Dikonfirmasi user: skip baris yg bobot MAUPUN target-nya
            // sama-sama kosong (bukan cuma bobot 0, krn baris data asli yg polaritas Minimize
            // & belum ada target pun bobotnya tetap terisi).
            // Judulnya tetap diingat supaya sub-baris a/b/c bisa ditampilkan di bawah induknya.
            $judul = rtrim(trim(preg_replace('/\s+/', ' ', (string) $baris['nama'])), ': ');
            if ((float) $baris['bobot'] === 0.0 && $baris['target'] === null && ! in_array($section, self::SECTION_WAJIB_SEMUA, true)) {
                $induk = $judul;

                continue;
            }

            // "a Evaluasi ..." (titiknya lupa diketik) tetap dianggap sub-KPI.
            $baris['nama'] = preg_replace('/^([a-h])\s+(?=\p{Lu})/u', '$1. ', (string) $baris['nama']);

            if (preg_match('/^\s*([a-h])\s*[.)]/i', $baris['nama'], $huruf)) {
                // "a." yang punya nomor sendiri di kolom A = kelompok baru, bukan lanjutan judul sebelumnya.
                if (strtolower($huruf[1]) === 'a' && ctype_digit($baris['no_urut'])) {
                    $induk = null;
                }
                $baris['induk'] = $induk === null ? null : mb_substr($induk, 0, 255);
            } else {
                // Judul tanpa bobot tapi bertarget (mis. "Nilai Penjualan Produk:") tetap jadi induk.
                $induk = (float) $baris['bobot'] === 0.0 && ! in_array($section, self::SECTION_WAJIB_SEMUA, true) ? $judul : null;
            }

            $hasil['total_bobot'] += (float) $baris['bobot'];
            $hasil['baris'][] = $baris;
        }

        // Dikonfirmasi user: sheet yg semua barisnya kosong (blm diisi HR sama sekali) di-skip
        // total, bukan diimport 0 KPI diam-diam.
        if ($format === 'section-flat' && $adaSectionTerdeteksi && $hasil['baris'] === [] && $hasil['warning'] === []) {
            $hasil['error'] = 'Sheet belum diisi HR (semua baris Bobot/Frekuensi kosong)';

            return $hasil;
        }

        if ($hasil['total_bobot'] > 100) {
            $hasil['warning'][] = 'Total bobot '.number_format($hasil['total_bobot'], 2).'% melebihi 100%';
        }

        return $hasil;
    }

    /**
     * Nomor KPI disimpan APA ADANYA dari kolom A (bisa "6", "6a", "1B", dll) -- tidak
     * boleh dipaksa jadi urutan baru sendiri, krn itu bikin sub-item ikut kehitung sbg
     * KPI baru & total jumlah KPI jadi salah (dikonfirmasi kasus Roys: "a. Tingkat
     * Ketersediaan Perjanjian" adalah anak dari KPI No 6, tapi sempat ke-generate jadi
     * "7" tersendiri krn kolom A-nya kosong di Excel).
     *
     * 2 pola anak-tanpa-nomor-induk yg ditemukan di file HR:
     * - Kolom A kosong (nama barisnya sendiri sudah berprefix "a."/"b." di teks, mis.
     *   sheet ROYS) -> turunkan huruf dari nomor induk terakhir ("6" -> "6a" -> "6b").
     * - Kolom A cuma huruf polos "a"/"b"/"c" tanpa angka (mis. sheet NOVI: baris "6
     *   Internal Service..." lalu anaknya ditulis 'a' polos di kolom A, bukan "6a") --
     *   digabung dgn ANGKA dari no_urut terakhir jadi "6a", bukan disimpan "a" polos
     *   (yg bakal tabrakan sesama "a" antar kelompok berbeda, dikonfirmasi kasus NOVI:
     *   3 baris "a" independen dlm 1 section yg sama).
     * Kolom A kosong tanpa induk numerik (jarang terjadi) -> fallback urut+1 spt sebelumnya.
     */
    private function bacaNoUrut(Worksheet $sheet, int $row, string $noUrutTerakhir): string
    {
        $mentah = trim((string) $sheet->getCell("A{$row}")->getValue());

        preg_match('/^(\d+)([a-z]?)$/i', $noUrutTerakhir, $indukMatch);
        $indukAngka = $indukMatch[1] ?? null;

        // Kolom A huruf polos ("a"/"b") -- gabung ke angka induk terakhir, BUKAN dipakai
        // apa adanya, krn huruf polos tanpa angka gampang tabrakan antar kelompok beda.
        if ($mentah !== '' && preg_match('/^[a-z]$/i', $mentah) && $indukAngka !== null) {
            return $indukAngka.strtolower($mentah);
        }

        if ($mentah !== '') {
            return $mentah;
        }

        if ($indukAngka !== null) {
            $hurufTerakhir = $indukMatch[2];

            return $indukAngka.($hurufTerakhir === '' ? 'a' : chr(ord($hurufTerakhir) + 1));
        }

        return $noUrutTerakhir !== '' ? $noUrutTerakhir.'a' : '1';
    }

    private function ambilPeriode(Worksheet $sheet): int
    {
        $judul = (string) $sheet->getCell('B1')->getValue();

        if (preg_match('/\d{4}/', $judul, $match)) {
            return (int) $match[0];
        }

        return (int) now()->year;
    }

    /**
     * @return array<string, mixed>|null null kalau baris kosong/bukan data KPI valid.
     */
    private function parseBarisKpi(Worksheet $sheet, int $row, string $section, string $nik, int $periode, string $noUrutTerakhir): ?array
    {
        $nama = trim((string) $sheet->getCell("B{$row}")->getValue());

        if ($nama === '') {
            return null;
        }

        $noUrut = $this->bacaNoUrut($sheet, $row, $noUrutTerakhir);

        $definisi = trim((string) $sheet->getCell("D{$row}")->getValue());
        $formulasi = trim((string) $sheet->getCell("E{$row}")->getValue());
        $kriteria = trim((string) $sheet->getCell("F{$row}")->getValue());
        $polaritas = trim((string) $sheet->getCell("I{$row}")->getValue()) ?: 'Maximize';
        $frekuensiExcel = strtoupper(trim((string) $sheet->getCell("J{$row}")->getValue()));
        // getFormattedValue() (bukan getValue()) supaya kolom Target yg diformat persen di
        // Excel (nilai mentah 1.0) tampil "100%" spt yg terlihat manusia di file aslinya --
        // beda dgn kolom Bobot yg SELALU persen shg lbh aman dikalkulasi manual di
        // bacaBobotPersen(), kolom Target campuran (kadang teks "Rp 10,20 Miliar"/"3.65 Kali",
        // kadang persen), getFormattedValue() menghormati format asli sel apa pun jenisnya.
        $target = $this->bacaTeksTampil($sheet, "M{$row}");

        // Beberapa baris punya frekuensi gabungan spt "Bulanan/Sesuai Audit" atau
        // "Bulanan / Sesuai Jadwal Rapat" -- dikonfirmasi user: kata pertama ("Bulanan")
        // dipakai sbg basis (Quarterly), sisanya cuma keterangan kapan persisnya dlm bulan itu,
        // disimpan di formula_penilaian supaya info tidak hilang begitu saja.
        $frekuensiKataPertama = trim(explode('/', $frekuensiExcel)[0]);
        $frekuensi = self::MAPPING_FREKUENSI[$frekuensiExcel] ?? self::MAPPING_FREKUENSI[$frekuensiKataPertama] ?? null;
        $catatanFrekuensi = $frekuensiExcel !== $frekuensiKataPertama && $frekuensi !== null
            ? "Frekuensi asli Excel: {$frekuensiExcel}"
            : null;

        $bobot = $this->bacaBobotPersen($sheet, "H{$row}");

        // Baris judul kelompok: tanpa bobot, dan target kosong atau frekuensinya gabungan.
        if ($bobot === 0.0 && ($target === '' || $frekuensi === null)) {
            return ['no_urut' => $noUrut, 'nama' => $nama, 'bobot' => 0.0, 'target' => null];
        }

        // Dikonfirmasi user: HR kadang nulis nama+bobot tapi belum sempat isi frekuensi/detail
        // lainnya sama sekali (spt parseBarisKpiFlat()) -- bobotnya nyata & harus tetap
        // terhitung ke total, bukan didiamkan hilang krn baris di-skip.
        if ($frekuensi === null && $bobot > 0) {
            $frekuensi = 'Quarterly';
            $catatanFrekuensi = 'Frekuensi belum ditentukan HR, default Quarterly. Detail KPI ini juga belum lengkap di Excel sumber.';
        } elseif ($frekuensi === null) {
            return [
                'no_urut' => $noUrut,
                '_warning' => "Baris {$row} ({$nama}): frekuensi '{$frekuensiExcel}' tidak dikenali, baris dilewati",
            ];
        }

        $mapping = self::MAPPING_SECTION[$section];

        return [
            'karyawan_id' => $nik,
            'no_urut' => $noUrut,
            'nama' => $nama,
            'sub' => $mapping['sub'],
            'tipe_kpi' => $mapping['tipe_kpi'],
            'target' => $target !== '' ? mb_substr($target, 0, 255) : null,
            'bobot' => $bobot,
            'polaritas' => in_array($polaritas, ['Minimize', 'Maximize'], true) ? $polaritas : 'Maximize',
            'tipe_cascade' => $mapping['tipe_cascade'],
            'tipe_target_bulanan' => 'Take Last Known',
            'frekuensi' => $frekuensi,
            'definisi' => $definisi !== '' ? $definisi : null,
            'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => $this->rangkaiFormula($sheet, $row, $formulasi, $kriteria, $catatanFrekuensi),
            ...$this->bacaKriteriaSkor($sheet, $row, 'N', 'O', 'P', 'Q'),
            'status' => 'aktif',
            'status_approval' => 'aktif',
            'periode' => $periode,
        ];
    }

    /**
     * Format matriks-vam (Dept. SDM & Tata Kelola): sama spt parseBarisKpi() (section
     * Cascade/Strategis Unit/Wajib) tapi ada kolom sisipan Data Konsolidasi (I)/Data Producer (J)
     * shg Frekuensi geser dari J ke I, Target dari M ke L, dan skor 4-1 dari N-Q ke M-P.
     */
    private function parseBarisKpiMatriksVam(Worksheet $sheet, int $row, string $section, string $nik, int $periode, string $noUrutTerakhir): ?array
    {
        $nama = trim((string) $sheet->getCell("B{$row}")->getValue());

        if ($nama === '') {
            return null;
        }

        $noUrut = $this->bacaNoUrut($sheet, $row, $noUrutTerakhir);

        $definisi = trim((string) $sheet->getCell("D{$row}")->getValue());
        $formulasi = trim((string) $sheet->getCell("E{$row}")->getValue());
        $kriteria = trim((string) $sheet->getCell("F{$row}")->getValue());
        $polaritas = trim((string) $sheet->getCell("H{$row}")->getValue()) ?: 'Maximize';
        $frekuensiExcel = strtoupper(trim((string) $sheet->getCell("I{$row}")->getValue()));
        $target = trim((string) $sheet->getCell("L{$row}")->getFormattedValue());

        $frekuensiKataPertama = trim(explode('/', $frekuensiExcel)[0]);
        $frekuensi = self::MAPPING_FREKUENSI[$frekuensiExcel] ?? self::MAPPING_FREKUENSI[$frekuensiKataPertama] ?? null;
        $catatanFrekuensi = $frekuensiExcel !== $frekuensiKataPertama && $frekuensi !== null
            ? "Frekuensi asli Excel: {$frekuensiExcel}"
            : null;

        $bobot = $this->bacaBobotPersen($sheet, "G{$row}");

        // Dikonfirmasi user: HR kadang nulis nama+bobot tapi belum sempat isi frekuensi/detail
        // lainnya sama sekali -- bobotnya nyata & harus tetap terhitung ke total, bukan
        // didiamkan hilang krn baris di-skip (sama spt parseBarisKpi()/parseBarisKpiFlat()).
        if ($frekuensi === null && $bobot > 0) {
            $frekuensi = 'Quarterly';
            $catatanFrekuensi = 'Frekuensi belum ditentukan HR, default Quarterly. Detail KPI ini juga belum lengkap di Excel sumber.';
        } elseif ($frekuensi === null) {
            return [
                'no_urut' => $noUrut,
                '_warning' => "Baris {$row} ({$nama}): frekuensi '{$frekuensiExcel}' tidak dikenali, baris dilewati",
            ];
        }

        $mapping = self::MAPPING_SECTION[$section];

        return [
            'karyawan_id' => $nik,
            'no_urut' => $noUrut,
            'nama' => $nama,
            'sub' => $mapping['sub'],
            'tipe_kpi' => $mapping['tipe_kpi'],
            'target' => $target !== '' ? mb_substr($target, 0, 255) : null,
            'bobot' => $bobot,
            'polaritas' => in_array($polaritas, ['Minimize', 'Maximize'], true) ? $polaritas : 'Maximize',
            'tipe_cascade' => $mapping['tipe_cascade'],
            'tipe_target_bulanan' => 'Take Last Known',
            'frekuensi' => $frekuensi,
            'definisi' => $definisi !== '' ? $definisi : null,
            'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => $this->rangkaiFormulaFlat($sheet, $row, $formulasi, $kriteria, $catatanFrekuensi),
            ...$this->bacaKriteriaSkor($sheet, $row, 'M', 'N', 'O', 'P'),
            'status' => 'aktif',
            'status_approval' => 'aktif',
            'periode' => $periode,
        ];
    }

    /**
     * Format flat (Outbond Logistik, Daan-Inbound): kolom geser 1 posisi ke kiri dibanding
     * format section -- A=No, B=Nama, C=Definisi, D=Formulasi, E=Kriteria, F=Satuan, G=Bobot,
     * H=Polaritas, I=Frekuensi, J=Konsolidasi, K=Producer, L=Target, M-P=threshold skor 4-1.
     * Tidak ada section WAJIB di format ini, semua baris dipetakan sama (MAPPING_FLAT).
     */
    private function parseBarisKpiFlat(Worksheet $sheet, int $row, string $nik, int $periode, string $noUrutTerakhir, ?string $section = null): ?array
    {
        // format 'flat' murni tidak punya section (selalu null di sini -> MAPPING_FLAT);
        // format 'section-flat' meneruskan section aktif (KPI CASCADE/STRATEGIS UNIT/
        // OPERASIONAL) supaya sub/tipe_kpi/tipe_cascade ikut section, bukan digeneralisir
        // jadi "KPI 2026" spt format flat.
        $mapping = $section !== null ? self::MAPPING_SECTION[$section] : self::MAPPING_FLAT;

        $nama = trim((string) $sheet->getCell("B{$row}")->getValue());

        if ($nama === '') {
            return null;
        }

        $noUrut = $this->bacaNoUrut($sheet, $row, $noUrutTerakhir);

        $definisi = trim((string) $sheet->getCell("C{$row}")->getValue());
        $formulasi = trim((string) $sheet->getCell("D{$row}")->getValue());
        $kriteria = trim((string) $sheet->getCell("E{$row}")->getValue());
        $polaritas = trim((string) $sheet->getCell("H{$row}")->getValue()) ?: 'Maximize';
        $frekuensiExcel = strtoupper(trim((string) $sheet->getCell("I{$row}")->getValue()));
        $target = trim((string) $sheet->getCell("L{$row}")->getFormattedValue());

        $frekuensiKataPertama = trim(explode('/', $frekuensiExcel)[0]);
        $frekuensi = self::MAPPING_FREKUENSI[$frekuensiExcel] ?? self::MAPPING_FREKUENSI[$frekuensiKataPertama] ?? null;
        $catatanFrekuensi = $frekuensiExcel !== $frekuensiKataPertama && $frekuensi !== null
            ? "Frekuensi asli Excel: {$frekuensiExcel}"
            : null;

        $bobot = $this->bacaBobotPersen($sheet, "G{$row}");

        // Baris "induk" kelompok (mis. "5 Manajemen Risiko Perusahaan") -- cuma judul, bobot
        // MAUPUN target sama-sama kosong, detail sebenarnya ada di sub-baris a/b/c di bawahnya.
        // Bukan KPI beneran, jadi jangan sampai keluar warning frekuensi segala -- treat spt
        // baris kosong (null), filter skip di parseSheet() yg menghapusnya dari hasil akhir.
        if ($bobot === 0.0 && $target === '') {
            return ['no_urut' => $noUrut, 'nama' => $nama, 'bobot' => 0.0, 'target' => null];
        }

        // Kadang HR nulis nama+bobot tapi belum sempat isi detail (definisi/formula/frekuensi)
        // sama sekali -- beda dari baris judul kelompok tanpa bobot sendiri (yg memang harus
        // di-skip). Baris berbobot ttp diimport (bobotnya nyata & harus terhitung ke total 100%)
        // dgn frekuensi default Quarterly, ditandai jelas di formula_penilaian.
        if ($frekuensi === null && $bobot > 0) {
            $frekuensi = 'Quarterly';
            $catatanFrekuensi = 'Frekuensi belum ditentukan HR, default Quarterly. Detail KPI ini juga belum lengkap di Excel sumber.';
        } elseif ($frekuensi === null) {
            return [
                'no_urut' => $noUrut,
                '_warning' => "Baris {$row} ({$nama}): frekuensi '{$frekuensiExcel}' tidak dikenali, baris dilewati",
            ];
        }

        return [
            'karyawan_id' => $nik,
            'no_urut' => $noUrut,
            'nama' => $nama,
            'sub' => $mapping['sub'],
            'tipe_kpi' => $mapping['tipe_kpi'],
            'target' => $target !== '' ? mb_substr($target, 0, 255) : null,
            'bobot' => $bobot,
            'polaritas' => in_array($polaritas, ['Minimize', 'Maximize'], true) ? $polaritas : 'Maximize',
            'tipe_cascade' => $mapping['tipe_cascade'],
            'tipe_target_bulanan' => 'Take Last Known',
            'frekuensi' => $frekuensi,
            'definisi' => $definisi !== '' ? $definisi : null,
            'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => $this->rangkaiFormulaFlat($sheet, $row, $formulasi, $kriteria, $catatanFrekuensi),
            ...$this->bacaKriteriaSkor($sheet, $row, 'M', 'N', 'O', 'P'),
            'status' => 'aktif',
            'status_approval' => 'aktif',
            'periode' => $periode,
        ];
    }

    /**
     * Kolom skor 4/3/2/1 (posisi beda per format -- N-Q utk "section", M-P utk "flat"/"section-flat",
     * lihat rangkaiFormula()/rangkaiFormulaFlat()) -- disimpan terstruktur di kpi_individu.kriteria_skor_*
     * supaya bisa ditampilkan sbg acuan saat atasan menilai, terpisah dari formula_penilaian bebas teks.
     *
     * @return array{kriteria_skor_4: ?string, kriteria_skor_3: ?string, kriteria_skor_2: ?string, kriteria_skor_1: ?string}
     */
    private function bacaKriteriaSkor(Worksheet $sheet, int $row, string $kolom4, string $kolom3, string $kolom2, string $kolom1): array
    {
        $baca = fn (string $kolom) => trim((string) $sheet->getCell("{$kolom}{$row}")->getValue()) ?: null;

        return [
            'kriteria_skor_4' => $baca($kolom4),
            'kriteria_skor_3' => $baca($kolom3),
            'kriteria_skor_2' => $baca($kolom2),
            'kriteria_skor_1' => $baca($kolom1),
        ];
    }

    /** Sama spt rangkaiFormula() tapi baca kolom M-P (bukan N-Q) sesuai geseran format flat. */
    private function rangkaiFormulaFlat(Worksheet $sheet, int $row, string $formulasi, string $kriteria, ?string $catatanFrekuensi = null): ?string
    {
        $n = trim((string) $sheet->getCell("M{$row}")->getValue());
        $o = trim((string) $sheet->getCell("N{$row}")->getValue());
        $p = trim((string) $sheet->getCell("O{$row}")->getValue());
        $q = trim((string) $sheet->getCell("P{$row}")->getValue());

        $bagian = array_filter([$formulasi, $kriteria]);
        $teks = implode("\n\n", $bagian);

        if ($n !== '' || $o !== '' || $p !== '' || $q !== '') {
            $teks .= ($teks !== '' ? "\n\n" : '')."Threshold skor:\n4 = {$n}\n3 = {$o}\n2 = {$p}\n1 = {$q}";
        }

        if ($catatanFrekuensi !== null) {
            $teks .= ($teks !== '' ? "\n\n" : '').$catatanFrekuensi;
        }

        return $teks !== '' ? $teks : null;
    }

    /** Sel rumus (mis. ='[1]VAM ...'!L9, file lain) dibaca dari hasil yang tersimpan di Excel. */
    private function bacaNilai(Worksheet $sheet, string $coordinate): mixed
    {
        $cell = $sheet->getCell($coordinate);

        return $cell->isFormula() ? $cell->getOldCalculatedValue() : $cell->getValue();
    }

    private function bacaTeksTampil(Worksheet $sheet, string $coordinate): string
    {
        $format = $sheet->getCell($coordinate)->getStyle()->getNumberFormat()->getFormatCode();

        return trim((string) NumberFormat::toFormattedString($this->bacaNilai($sheet, $coordinate), $format));
    }

    /**
     * Excel menyimpan sel format persen sbg pecahan desimal mentah (0.05 utk tampilan "5%"),
     * bukan angka 5 -- getValue() polos mengembalikan 0.05 apa adanya, harus dikali 100 supaya
     * cocok dgn skema kpi_individu.bobot yg berisi angka persen (5, bukan 0.05).
     */
    private function bacaBobotPersen(Worksheet $sheet, string $coordinate): float
    {
        $nilai = $this->bacaNilai($sheet, $coordinate);

        if (is_numeric($nilai)) {
            return round(((float) $nilai) * 100, 4);
        }

        return (float) str_replace('%', '', trim((string) $nilai));
    }

    /**
     * $formulasi (kolom E) dimasukkan ke sini, bukan ke kolom target -- target di skema cuma
     * varchar(255), sedangkan Formulasi Excel kadang berupa paragraf panjang (pernah bikin
     * insert gagal "Data too long for column 'target'"). formula_penilaian bertipe text jadi
     * aman menampung teks sepanjang apapun.
     */
    private function rangkaiFormula(Worksheet $sheet, int $row, string $formulasi, string $kriteria, ?string $catatanFrekuensi = null): ?string
    {
        $n = trim((string) $sheet->getCell("N{$row}")->getValue());
        $o = trim((string) $sheet->getCell("O{$row}")->getValue());
        $p = trim((string) $sheet->getCell("P{$row}")->getValue());
        $q = trim((string) $sheet->getCell("Q{$row}")->getValue());

        $bagian = array_filter([$formulasi, $kriteria]);
        $teks = implode("\n\n", $bagian);

        if ($n !== '' || $o !== '' || $p !== '' || $q !== '') {
            $teks .= ($teks !== '' ? "\n\n" : '')."Threshold skor:\n4 = {$n}\n3 = {$o}\n2 = {$p}\n1 = {$q}";
        }

        if ($catatanFrekuensi !== null) {
            $teks .= ($teks !== '' ? "\n\n" : '').$catatanFrekuensi;
        }

        return $teks !== '' ? $teks : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseBarisWajib(Worksheet $sheet, int $row, string $nik, int $periode, string $noUrutTerakhir): ?array
    {
        $nama = trim((string) $sheet->getCell("B{$row}")->getValue());

        if ($nama === '') {
            return null;
        }

        $noUrut = $this->bacaNoUrut($sheet, $row, $noUrutTerakhir);

        $definisi = trim((string) $sheet->getCell("D{$row}")->getValue());
        $tipe = trim((string) $sheet->getCell("E{$row}")->getValue());
        $rewardPunishment = trim((string) $sheet->getCell("F{$row}")->getValue());

        $mapping = self::MAPPING_SECTION[self::SECTION_WAJIB];

        $definisiLengkap = $definisi;
        if ($rewardPunishment !== '') {
            $definisiLengkap .= " [{$rewardPunishment}]";
        }
        if ($tipe !== '') {
            $definisiLengkap .= " [{$tipe}]";
        }
        $definisiLengkap .= ' [Bobot belum ditentukan, menyusul dari HR/atasan]';

        return [
            'karyawan_id' => $nik,
            'no_urut' => $noUrut,
            'nama' => $nama,
            'sub' => $mapping['sub'],
            'tipe_kpi' => $mapping['tipe_kpi'],
            'target' => null,
            'bobot' => 0,
            'polaritas' => 'Maximize',
            'tipe_cascade' => $mapping['tipe_cascade'],
            'tipe_target_bulanan' => 'Take Last Known',
            'frekuensi' => 'Yearly',
            'definisi' => $definisiLengkap,
            'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => null,
            'status' => 'aktif',
            'status_approval' => 'aktif',
            'periode' => $periode,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $hasil
     */
    private function tampilkanRingkasan(\Illuminate\Support\Collection $hasil): void
    {
        foreach ($hasil as $sheetHasil) {
            $this->newLine();
            $this->line("=== {$sheetHasil['sheet']}: {$sheetHasil['nama_excel']} ({$sheetHasil['nik']}) ===");

            if ($sheetHasil['error']) {
                $this->error('  '.$sheetHasil['error']);

                continue;
            }

            if ($sheetHasil['sudah_ada']) {
                $this->warn('  Sudah pernah diimport untuk periode '.$sheetHasil['periode'].', dilewati.');

                continue;
            }

            $this->info('  '.count($sheetHasil['baris']).' KPI, total bobot '.number_format($sheetHasil['total_bobot'], 2).'%, periode '.$sheetHasil['periode']);

            foreach ($sheetHasil['warning'] as $warning) {
                $this->warn('  ⚠ '.$warning);
            }

            $this->table(
                ['No', 'Nama KPI', 'Sub', 'Tipe KPI', 'Bobot%', 'Frekuensi'],
                collect($sheetHasil['baris'])->map(fn (array $b) => [
                    $b['no_urut'], $b['nama'], $b['sub'], $b['tipe_kpi'], $b['bobot'], $b['frekuensi'],
                ])
            );
        }
    }
}
