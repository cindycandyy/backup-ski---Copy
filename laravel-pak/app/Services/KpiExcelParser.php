<?php

namespace App\Services;

use App\Models\KpiIndividu;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Parser formulir KPI Individu Excel resmi HR (1 sheet = 1 karyawan).
 *
 * Mendukung 4 tata letak formulir HR:
 * - 'section'      : 3 section Cascade/Strategis Unit/Wajib, kolom A-Q (Definisi D, Bobot H, Frekuensi J, Target M)
 * - 'flat'         : 1 section polos "KPI 2026", kolom geser 1 ke kiri A-P (Definisi C, Bobot G, Frekuensi I, Target L)
 * - 'section-flat' : section Cascade/Strategis Unit/Wajib/Operasional/Kinerja, tapi posisi kolom sama dgn 'flat'
 * - 'matriks-vam'  : section spt 'section' dgn Definisi D, tapi Bobot G, Frekuensi I, Target L, skor 4-1 di M-P
 *
 * Field yang tidak punya padanan langsung di Excel (tipe_validitas, tipe_cascade,
 * tipe_target_bulanan) dipetakan sesuai keputusan yang sudah dikonfirmasi manual ke HR/user.
 */
class KpiExcelParser
{
    public const FORMAT_DIDUKUNG = ['section', 'flat', 'section-flat', 'matriks-vam'];

    public const SECTION_CASCADE = 'KPI CASCADE';

    public const SECTION_STRATEGIS = 'KPI STRATEGIS UNIT';

    public const SECTION_WAJIB = 'KPI WAJIB';

    /** Varian nama section WAJIB di file yg lebih baru (Riset & Pengembangan, SPM PPM,
     *  Hukum & Tata Kelola) -- isinya identik dgn SECTION_WAJIB, cuma judulnya beda. */
    public const SECTION_WAJIB_ALT = 'KPI WAJIB / PBI ±10%';

    /** Section baru khusus format section-flat (SPM PPM, Hukum & Tata Kelola) -- dikonfirmasi
     *  user: diperlakukan sama persis spt KPI STRATEGIS UNIT (individual, tidak diturunkan). */
    public const SECTION_OPERASIONAL = 'KPI OPERASIONAL';

    /** Section satu-satunya di 2 sheet SVP ATM/TAR (Riset & Pengembangan) -- tidak ada
     *  pemisahan Cascade/Strategis/Wajib sama sekali. Dikonfirmasi user: masukin apa adanya,
     *  diperlakukan spt KPI STRATEGIS UNIT (individual, tidak diturunkan). KPI Wajib sheet ini
     *  ditambahkan manual terpisah krn sheetnya sendiri tidak punya section KPI Wajib. */
    public const SECTION_KINERJA = 'KPI KINERJA';

    /** Baris penjumlahan section WAJIB (isi kolom Bobot cuma formula =SUM(...), bukan data) --
     *  dilewati spt section header, bukan diproses jadi baris KPI. */
    public const SENTINEL_SUBTOTAL = 'SUB TOTAL KPI';

    /** Satu-satunya section di format flat (Outbond Logistik, Daan-Inbound) -- baris header
     *  itu sendiri diabaikan sbg data, tapi tidak menandai section lain spt format section. */
    public const SECTION_FLAT = 'KPI 2026';

    /** Dikonfirmasi user: format flat tidak punya pemisahan section, semua baris jadi generik. */
    public const MAPPING_FLAT = ['tipe_kpi' => 'Teknis Unit Kerja', 'sub' => 'KPI 2026', 'tipe_cascade' => 'Direct'];

    /** Dikonfirmasi user: tiap section Excel dipetakan ke tipe_kpi + sub + tipe_cascade tetap. */
    public const MAPPING_SECTION = [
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
    public const SECTION_WAJIB_SEMUA = [self::SECTION_WAJIB, self::SECTION_WAJIB_ALT];

    public const MAPPING_FREKUENSI = [
        'TAHUNAN' => 'Yearly',
        'BULANAN' => 'Quarterly',
        'TRIWULANAN' => 'Quarterly',
        'SEMESTERAN' => 'Semesteran',
    ];

    /** Baris footer setelah section WAJIB -- sentinel utk stop parsing, bukan data KPI. */
    public const SENTINEL_FOOTER = ['DITETAPKAN TANGGAL', 'KARYAWAN YANG DINILAI', 'NAMA', 'JABATAN'];

    public function muatSpreadsheet(string $path): Spreadsheet
    {
        return IOFactory::load($path);
    }

    public function normalisasiNik(string $nik): string
    {
        return strtoupper(str_replace(['.', ' '], '', trim($nik)));
    }

    /**
     * Baca nama & NIK dari sel C4/D4 sheet.
     *
     * @return array{nama_excel: string, nik_mentah: string, nik: string}
     */
    public function bacaIdentitasSheet(Worksheet $sheet, ?string $format = null): array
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

        return [
            'nama_excel' => $namaExcel,
            'nik_mentah' => $nikMentah,
            'nik' => $this->normalisasiNik($nikMentah),
        ];
    }

    /**
     * Deteksi otomatis salah satu dari 4 format formulir KPI berdasarkan posisi label kolom
     * header (Bobot, Frekuensi/Periode Penilaian, Target, Definisi) pada baris 4..10 dan
     * keberadaan baris section (KPI CASCADE / STRATEGIS UNIT / WAJIB / OPERASIONAL / KINERJA).
     *
     * Mengembalikan null jika struktur header sheet tidak cocok dengan template formulir KPI HR
     * (mis. sheet matriks VAM rekap, sheet jadwal, atau file Excel lain).
     */
    public function deteksiFormat(Worksheet $sheet): ?string
    {
        $posisi = $this->temukanPosisiHeader($sheet);

        if ($posisi === null) {
            return null;
        }

        $adaSection = $this->adaBarisSection($sheet, $posisi['row'] + 1);

        if ($posisi['layout'] === 'section') {
            return $adaSection ? 'section' : null;
        }

        if (! $adaSection) {
            return 'flat';
        }

        return $posisi['definisi_di_d'] ? 'matriks-vam' : 'section-flat';
    }

    /**
     * Cari sheet pertama di workbook yang NIK-nya cocok dengan NIK target (setelah normalisasi).
     *
     * @return array{sheet: Worksheet, format: ?string}|null
     */
    public function cariSheetUntukNik(Spreadsheet $spreadsheet, string $nikTarget): ?array
    {
        $nikNorm = $this->normalisasiNik($nikTarget);

        if ($nikNorm === '') {
            return null;
        }

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $format = $this->deteksiFormat($sheet);
            $identitas = $this->bacaIdentitasSheet($sheet, $format);

            if ($identitas['nik'] === $nikNorm) {
                return [
                    'sheet' => $sheet,
                    'format' => $format,
                ];
            }
        }

        return null;
    }

    /**
     * @return array{
     *     sheet: string, nama_excel: string, nik_mentah: string, nik: ?string, error: ?string,
     *     sudah_ada: bool, periode: ?int, baris: array<int, array<string, mixed>>,
     *     warning: array<int, string>, total_bobot: float,
     * }
     */
    public function parseSheet(
        Worksheet $sheet,
        string $format,
        ?string $nikOverride = null,
        ?int $stopBeforeRow = null,
        int $startRow = 10,
        bool $cekDatabase = true
    ): array {
        $identitas = $this->bacaIdentitasSheet($sheet, $format);
        $namaExcel = $identitas['nama_excel'];
        $nikMentah = $identitas['nik_mentah'];

        $nik = $nikOverride !== null
            ? $this->normalisasiNik($nikOverride)
            : $identitas['nik'];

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

        if ($cekDatabase) {
            if (! User::where('nik', $nik)->exists()) {
                $hasil['error'] = "NIK '{$nik}' (mentah: '{$nikMentah}') tidak ditemukan di tabel users";

                return $hasil;
            }

            if (KpiIndividu::where('karyawan_id', $nik)->where('periode', $periode)->exists()) {
                $hasil['sudah_ada'] = true;

                return $hasil;
            }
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

            // Baris yang disembunyikan di Excel = sengaja dikeluarkan (mis. blok KPI yang tidak berlaku), jangan ikut diimpor.
            if (! $sheet->getRowDimension($row)->getVisible()) {
                continue;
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

    public function ambilPeriode(Worksheet $sheet): int
    {
        $judul = (string) $sheet->getCell('B1')->getValue();

        if (preg_match('/\d{4}/', $judul, $match)) {
            return (int) $match[0];
        }

        return (int) now()->year;
    }

    /**
     * Cari baris header tabel KPI di rentang baris 4..10 dan kenali tata letak kolomnya.
     *
     * @return array{row: int, layout: string, definisi_di_d: bool}|null
     */
    private function temukanPosisiHeader(Worksheet $sheet): ?array
    {
        for ($row = 4; $row <= 10; $row++) {
            $hasil = $this->cekBarisHeader($sheet, $row, false);
            if ($hasil !== null) {
                return $hasil;
            }
        }

        // Fallback jika label header terpecah di 2 baris berurutan (mis. baris 7 & 8 / 8 & 9).
        for ($row = 4; $row <= 9; $row++) {
            $hasil = $this->cekBarisHeader($sheet, $row, true);
            if ($hasil !== null) {
                return $hasil;
            }
        }

        return null;
    }

    /**
     * @return array{row: int, layout: string, definisi_di_d: bool}|null
     */
    private function cekBarisHeader(Worksheet $sheet, int $row, bool $gabungBarisBerikutnya): ?array
    {
        $baca = function (string $col) use ($sheet, $row, $gabungBarisBerikutnya): string {
            $teks = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $sheet->getCell("{$col}{$row}")->getValue())));
            if ($teks === '' && $gabungBarisBerikutnya) {
                $teks = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $sheet->getCell("{$col}".($row + 1))->getValue())));
            }

            return $teks;
        };

        $cocokBobot = fn (string $t): bool => str_contains($t, 'BOBOT');
        $cocokFrekuensi = fn (string $t): bool => str_contains($t, 'FREKUENSI') || str_contains($t, 'PERIODE');
        $cocokTarget = fn (string $t): bool => str_contains($t, 'TARGET');
        $cocokDefinisi = fn (string $t): bool => str_contains($t, 'DEFINISI');
        $cocokFormulasi = fn (string $t): bool => str_contains($t, 'FORMULASI') || str_contains($t, 'FORMULA');

        $barisAkhirHeader = $gabungBarisBerikutnya ? $row + 1 : $row;

        // Tata letak 'section': Bobot di H, Frekuensi/Periode di J, Target di M.
        if ($cocokBobot($baca('H')) && $cocokFrekuensi($baca('J')) && $cocokTarget($baca('M'))) {
            return [
                'row' => $barisAkhirHeader,
                'layout' => 'section',
                'definisi_di_d' => true,
            ];
        }

        // Tata letak 'flat' / 'section-flat' / 'matriks-vam': Bobot di G, Frekuensi/Periode di I, Target di L.
        if ($cocokBobot($baca('G')) && $cocokFrekuensi($baca('I')) && $cocokTarget($baca('L'))) {
            $c = $baca('C');
            $d = $baca('D');
            $e = $baca('E');
            $definisiDiD = ($cocokDefinisi($d) && ! $cocokDefinisi($c))
                || ($cocokFormulasi($e) && ! $cocokFormulasi($d) && ! $cocokDefinisi($c));

            return [
                'row' => $barisAkhirHeader,
                'layout' => 'flat',
                'definisi_di_d' => $definisiDiD,
            ];
        }

        return null;
    }

    private function adaBarisSection(Worksheet $sheet, int $mulaiBaris): bool
    {
        $maxRow = $sheet->getHighestRow();

        for ($row = $mulaiBaris; $row <= $maxRow; $row++) {
            $kolomBUpper = strtoupper(trim((string) $sheet->getCell("B{$row}")->getValue()));

            if (isset(self::MAPPING_SECTION[$kolomBUpper])) {
                return true;
            }

            if (in_array($kolomBUpper, self::SENTINEL_FOOTER, true)) {
                break;
            }
        }

        return false;
    }

    /**
     * Nomor KPI disimpan APA ADANYA dari kolom A (bisa "6", "6a", "1B", dll) -- tidak
     * boleh dipaksa jadi urutan baru sendiri, krn itu bikin sub-item ikut kehitung sbg
     * KPI baru & total jumlah KPI jadi salah.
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
        $target = $this->bacaTeksTampil($sheet, "M{$row}");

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
     * Format flat (Outbond Logistik, Daan-Inbound) & section-flat: kolom geser 1 posisi ke kiri
     * dibanding format section -- A=No, B=Nama, C=Definisi, D=Formulasi, E=Kriteria, F=Satuan,
     * G=Bobot, H=Polaritas, I=Frekuensi, J=Konsolidasi, K=Producer, L=Target, M-P=threshold skor 4-1.
     */
    private function parseBarisKpiFlat(Worksheet $sheet, int $row, string $nik, int $periode, string $noUrutTerakhir, ?string $section = null): ?array
    {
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

        if ($bobot === 0.0 && $target === '') {
            return ['no_urut' => $noUrut, 'nama' => $nama, 'bobot' => 0.0, 'target' => null];
        }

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

    private function bacaBobotPersen(Worksheet $sheet, string $coordinate): float
    {
        $nilai = $this->bacaNilai($sheet, $coordinate);

        if (is_numeric($nilai)) {
            return round(((float) $nilai) * 100, 4);
        }

        return (float) str_replace('%', '', trim((string) $nilai));
    }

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
}
