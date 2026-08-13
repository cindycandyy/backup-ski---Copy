<?php

namespace Database\Seeders;

use App\Models\AtasanKaryawan;
use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\KpiIndividu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * DATA ASLI Dept. Satuan Pengawas Internal (SPI), PT. Petrosida Gresik -- bukan dummy.
 * Sumber: "FINAL 01. Formulir Cascading KPI (VAM)" dan "FINAL 02. Formulir KPI Individu - SPI"
 * yang diberikan langsung oleh user.
 *
 * KPI Individu Anno (TP12242) diambil persis dari formulir individunya (definisi & formula
 * lengkap tersedia di dokumen). 5 karyawan lain direkonstruksi dari kolom VAM per-orang --
 * field yang tidak tersedia di VAM (definisi/formula/tipe_validitas/frekuensi) dibiarkan
 * kosong, tidak dikarang.
 *
 * KPI Wajib (7 item terakhir Anno) bobotnya tidak tercantum eksplisit di dokumen -- diisi 0
 * dan definisinya diberi catatan menunggu penentuan HR/atasan (dikonfirmasi user, bukan asumsi).
 */
class SpiRealDataSeeder extends Seeder
{
    private const PERIODE = 2026;

    public function run(): void
    {
        $spi = Departemen::firstOrCreate(['nama' => 'Satuan Pengawas Internal']);

        $jabatanSvp = Jabatan::updateOrCreate(
            ['departemen_id' => $spi->id, 'kode' => 'SPI.1'],
            ['nama' => 'SVP', 'urutan' => 1]
        );
        $jabatanStaffMadya = Jabatan::updateOrCreate(
            ['departemen_id' => $spi->id, 'kode' => 'SPI.2'],
            ['nama' => 'STAFF MADYA', 'urutan' => 2]
        );
        $jabatanStaffPemula = Jabatan::updateOrCreate(
            ['departemen_id' => $spi->id, 'kode' => 'SPI.3'],
            ['nama' => 'STAFF PEMULA', 'urutan' => 3]
        );

        $erfan = $this->buatUser('T2115300', 'Erfan Sucahyo Lukito', $spi, $jabatanSvp, 'SVP', 'atasan');
        $didik = $this->buatUser('TP03196', 'Didik Sudaryono', $spi, $jabatanStaffMadya, 'Staff Madya', 'user');
        $ika = $this->buatUser('TP11225', 'Ika Siswati', $spi, $jabatanStaffMadya, 'Staff Madya', 'user');
        $pudika = $this->buatUser('TP18367', 'Pudika A', $spi, $jabatanStaffPemula, 'Staff Pemula', 'user');
        $mufidatul = $this->buatUser('TP19411', 'Mufidatul F.H', $spi, $jabatanStaffPemula, 'Staff Pemula', 'user');
        $anno = $this->buatUser('TP12242', 'Anno Silaga Al Muharam', $spi, $jabatanStaffPemula, 'Staff Pemula', 'user');

        foreach ([$didik, $ika, $pudika, $mufidatul, $anno] as $bawahan) {
            AtasanKaryawan::updateOrCreate(
                ['karyawan_nik' => $bawahan->nik, 'periode' => self::PERIODE],
                ['atasan_nik' => $erfan->nik]
            );
        }

        $this->seedKpiAnno($anno->nik);
        $this->seedKpiErfan($erfan->nik);
        $this->seedKpiDidik($didik->nik);
        $this->seedKpiIka($ika->nik);
        $this->seedKpiPudika($pudika->nik);
        $this->seedKpiMufidatul($mufidatul->nik);
    }

    private function buatUser(string $nik, string $nama, Departemen $dep, Jabatan $jabatan, string $labelJabatan, string $akses): User
    {
        return User::updateOrCreate(
            ['nik' => $nik],
            [
                'nama' => $nama,
                'jabatan' => $labelJabatan,
                'departemen' => $dep->nama,
                'iddep' => $dep->id,
                'departemen_id' => $dep->id,
                'jabatan_id' => $jabatan->id,
                'akses' => $akses,
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );
    }

    private function kpi(string $nik, int $noUrut, string $nama, array $data): void
    {
        KpiIndividu::updateOrCreate(
            ['karyawan_id' => $nik, 'periode' => self::PERIODE, 'nama' => $nama],
            [
                'no_urut' => $noUrut,
                'status' => 'aktif',
                'status_approval' => 'aktif',
                ...$data,
            ]
        );
    }

    /**
     * Formulir KPI Individu 2026 -- Anno Silaga Al Muharam (TP12242), Staff Pemula, Dept. SPI.
     *
     * Skema kpi_individu.tipe_kpi cuma punya 3 pilihan ENUM (Teknis Unit Kerja/Teknis
     * Individu/Kepemimpinan) -- tidak sama dgn kategori dokumen asli (KPI Cascade/KPI
     * Operasional Unit/KPI Wajib). Kategori dokumen asli disimpan apa adanya di kolom
     * `sub` (free text) supaya tidak hilang, `tipe_kpi` diisi pendekatan tipe_kpi tervalid
     * terdekat (Cascade -> Teknis Unit Kerja krn ukuran company-wide, Operasional Unit ->
     * Teknis Individu krn deliverable pribadi, Wajib -> Kepemimpinan krn sifatnya
     * compliance/perilaku company-wide, bukan pilihan yg didikte dokumen).
     */
    private function seedKpiAnno(string $nik): void
    {
        $this->kpi($nik, 1, 'Laba Bersih', [
            'sub' => 'KPI Cascade',
            'tipe_kpi' => 'Teknis Unit Kerja',
            'target' => 'Realisasi Nilai Laba Bersih dibanding Target RKAP 2026',
            'bobot' => 2,
            'polaritas' => 'Maximize',
            'tipe_cascade' => 'Parent Cascading',
            'tipe_target_bulanan' => 'Take Last Known',
            'frekuensi' => 'Yearly',
            'definisi' => 'Laba Setelah Pajak',
            'tujuan_kpi' => null,
            'tipe_validitas' => 'SISTEM',
            'formula_penilaian' => 'Realisasi Thn x / Target Thn x × 100%. Jika % pencapaian melampaui 110%, angka yang digunakan maksimal 110%. Target harus positif.',
        ]);

        $this->kpi($nik, 2, 'Laporan Hasil Audit (LHA) tahun 2026', [
            'sub' => 'KPI Operasional Unit',
            'tipe_kpi' => 'Teknis Individu',
            'target' => '10 LHA',
            'bobot' => 20,
            'polaritas' => 'Maximize',
            'tipe_cascade' => 'Direct',
            'tipe_target_bulanan' => 'Akumulasi',
            'frekuensi' => 'Yearly',
            'definisi' => 'Pelaksanaan audit sesuai target Rencana Audit Tahunan (RAT) berdasarkan Laporan Hasil Audit (LHA) sebanyak 10 LHA.',
            'tujuan_kpi' => null,
            'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Jumlah Laporan Hasil Audit (LHA) yang terbit / Target Laporan Hasil Audit (LHA).',
        ]);

        $this->kpi($nik, 3, 'Audit Sistem Manajemen', [
            'sub' => 'KPI Operasional Unit',
            'tipe_kpi' => 'Teknis Individu',
            'target' => 'Ketepatan pelaksanaan dan penyelesaian Laporan Audit Sistem Manajemen dalam waktu 4 (empat) minggu atau 1 (satu) bulan',
            'bobot' => 18,
            'polaritas' => 'Maximize',
            'tipe_cascade' => 'Direct',
            'tipe_target_bulanan' => 'Take Last Known',
            'frekuensi' => 'Yearly',
            'definisi' => 'Ketepatan pelaksanaan dan penyelesaian Laporan Audit Sistem Manajemen dalam waktu 4 (empat) minggu atau 1 (satu) bulan.',
            'tujuan_kpi' => null,
            'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Audit SM selesai ≤1 bulan (100%). Selesai 1-7 hari dari target (75%). Selesai 8-14 hari dari target (50%). Selesai >14 hari dari target (25%).',
        ]);

        $this->kpi($nik, 4, 'Laporan Keuangan Audited', [
            'sub' => 'KPI Operasional Unit',
            'tipe_kpi' => 'Teknis Individu',
            'target' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI) di tanggal 30 Juni tahun berikutnya.',
            'bobot' => 20,
            'polaritas' => 'Maximize',
            'tipe_cascade' => 'Direct',
            'tipe_target_bulanan' => 'Take Last Known',
            'frekuensi' => 'Yearly',
            'definisi' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI) di tanggal 30 Juni tahun berikutnya.',
            'tujuan_kpi' => null,
            'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'LAI selesai tepat waktu (100%). Selesai 1-7 hari dari target (75%). Selesai 8-14 hari dari target (50%). Selesai >14 hari dari target (25%).',
        ]);

        $this->kpi($nik, 5, 'Monitoring Tindak Lanjut arahan Pemegang Saham', [
            'sub' => 'KPI Operasional Unit',
            'tipe_kpi' => 'Teknis Individu',
            'target' => 'Penyelesaian rekomendasi arahan RUPS Kinerja 2025 & RUPS RKAP 2026 (triwulan)',
            'bobot' => 15,
            'polaritas' => 'Maximize',
            'tipe_cascade' => 'Direct',
            'tipe_target_bulanan' => 'Rata-rata',
            'frekuensi' => 'Quarterly',
            'definisi' => 'Penyelesaian rekomendasi arahan RUPS Kinerja 2025 & RUPS RKAP 2026 (triwulan).',
            'tujuan_kpi' => null,
            'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Arahan RUPS yang selesai ditindaklanjuti / Total Arahan RUPS × 100%.',
        ]);

        $this->kpi($nik, 6, 'Monitoring penyelesaian Tindak Lanjut hasil audit Internal', [
            'sub' => 'KPI Operasional Unit',
            'tipe_kpi' => 'Teknis Individu',
            'target' => 'Realisasi tindak lanjut rekomendasi audit internal yang terbit tahun lalu (Y-1) dengan kategori "selesai" dibandingkan dengan total rekomendasi',
            'bobot' => 15,
            'polaritas' => 'Maximize',
            'tipe_cascade' => 'Direct',
            'tipe_target_bulanan' => 'Rata-rata',
            'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi tindak lanjut rekomendasi audit internal yang terbit tahun lalu (Y-1) dengan kategori "selesai" dibandingkan dengan total rekomendasi.',
            'tujuan_kpi' => null,
            'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'A / B × 100%. A = Realisasi tindak lanjut rekomendasi audit internal dengan kategori "Selesai" pada periode pengukuran. B = Total rekomendasi dari auditor internal/eksternal perusahaan yang dipantau pada periode pengukuran.',
        ]);

        $this->kpi($nik, 7, 'Penyelesaian Laporan Kegiatan Bulanan', [
            'sub' => 'KPI Operasional Unit',
            'tipe_kpi' => 'Teknis Individu',
            'target' => 'Laporan Kinerja bulanan Dept. Satuan Pengawas Internal disampaikan kepada Direktur Utama max. tgl 15 bulan berikutnya',
            'bobot' => 10,
            'polaritas' => 'Maximize',
            'tipe_cascade' => 'Direct',
            'tipe_target_bulanan' => 'Rata-rata',
            'frekuensi' => 'Monthly',
            'definisi' => 'Laporan Kinerja bulanan Dept. Satuan Pengawas Internal disampaikan kepada Direktur Utama max. tgl 15 bulan berikutnya.',
            'tujuan_kpi' => null,
            'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Laporan Kegiatan selesai tepat waktu hingga 5 hari dari target (100%). Selesai 6-8 hari dari target (75%). Selesai 9-11 hari dari target (50%). Selesai ≥12 hari dari target (25%).',
        ]);

        $kpiWajib = [
            'Zero Indisipliner' => 'Tingkat kepatuhan kedisiplinan pegawai yang diukur dari jumlah kasus tindakan indisipliner/pelanggaran kedisiplinan yang terverifikasi dalam periode penilaian (berdasarkan mekanisme verifikasi internal seperti hasil pemeriksaan/keputusan disiplin).',
            'Zero Accident' => 'Jumlah kecelakaan kerja (accident) yang terjadi pada periode penilaian, yang tercatat dan divalidasi sesuai standar K3/SHE organisasi. Dihitung berdasarkan jumlah kejadian kecelakaan kerja dan/atau kejadian PAK pada periode penilaian sesuai kategori yang ditetapkan perusahaan.',
            'Learning Effectiveness' => 'Mengukur total waktu training yang digunakan dalam satu periode penilaian sesuai dengan kebutuhan peningkatan kompetensi karyawan.',
            'Performance Management Compliance' => 'Kepatuhan penerapan siklus performance management (penyusunan target, review berkala, penilaian, rating, approval) sesuai SOP/timeline. Persentase tingkat kepatuhan terhadap proses penilaian kinerja pada suatu periode, yang diukur dari seberapa banyak formulir penilaian yang memenuhi kriteria valid dibandingkan dengan total formulir yang diserahkan/dikumpulkan.',
            'Compliance Commitment' => 'Tingkat kepatuhan unit terhadap penerapan dan pelaksanaan kebijakan/ketentuan GCG yang ditetapkan (Kebijakan GCG, Whistleblowing) yang dibuktikan dengan pakta integritas karyawan.',
            'Risk Management Compliance' => 'Kepatuhan penerapan risk management unit kerja sebagai Risk Owner (penyusunan identifikasi risiko, review berkala, asesmen risiko) sesuai SOP/timeline. Persentase tingkat kepatuhan terhadap proses penilaian risk management complience pada satu periode.',
            'Corporate Innovation Contribution' => 'Mengukur besarnya keterlibatan inovasi karyawan pada periode penilaian serta persentase kontribusi inovasi perusahaan yang berhasil/terverifikasi sesuai kriteria yang ditetapkan pada periode penilaian.',
        ];

        $noUrut = 8;
        foreach ($kpiWajib as $nama => $definisi) {
            $this->kpi($nik, $noUrut, $nama, [
                'sub' => 'KPI Wajib',
                'tipe_kpi' => 'Kepemimpinan',
                'target' => null,
                'bobot' => 0,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Take Last Known',
                'frekuensi' => 'Yearly',
                'definisi' => $definisi.' [Bobot belum ditentukan, menyusul dari HR/atasan]',
                'tujuan_kpi' => null,
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => null,
            ]);
            $noUrut++;
        }
    }

    /**
     * Helper isi KPI dari kolom VAM 1 orang. Skema kpi_individu.tipe_kpi & tipe_cascade
     * cuma punya pilihan ENUM tetap yg tidak identik dgn istilah VAM asli (Fully/Partially
     * Cascaded/Contributing) -- label VAM asli disimpan apa adanya di `sub`, `tipe_cascade`
     * dipetakan ke ENUM tervalid terdekat (Fully->Parent Cascading, Partially->Cascading,
     * Contributing->Direct krn dukungan tdk langsung thd KPI atasan). Field yg tidak
     * tersedia di VAM (definisi/formula/tipe_validitas/frekuensi) dibiarkan null/DOKUMEN
     * default, tidak dikarang.
     *
     * @param  list<array{nama: string, bobot: float, target: string, cascade: string|null}>  $daftar
     */
    private function seedDariVam(string $nik, array $daftar): void
    {
        $petaCascade = [
            'Fully Cascaded' => 'Parent Cascading',
            'Partially Cascaded' => 'Cascading',
            'Contributing' => 'Direct',
        ];

        $noUrut = 1;
        foreach ($daftar as $item) {
            $this->kpi($nik, $noUrut, $item['nama'], [
                'sub' => 'KPI VAM'.($item['cascade'] ? " ({$item['cascade']})" : ''),
                'tipe_kpi' => 'Teknis Individu',
                'target' => $item['target'],
                'bobot' => $item['bobot'],
                'polaritas' => 'Maximize',
                'tipe_cascade' => $petaCascade[$item['cascade']] ?? 'Direct',
                'tipe_target_bulanan' => 'Take Last Known',
                'frekuensi' => 'Yearly',
                'definisi' => null,
                'tujuan_kpi' => null,
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => null,
            ]);
            $noUrut++;
        }
    }

    /** Erfan Sucahyo Lukito (SVP, T2115300) -- kolom VAM miliknya, 11 KPI. */
    private function seedKpiErfan(string $nik): void
    {
        $this->seedDariVam($nik, [
            ['nama' => 'Excess of ROIC to WACC', 'bobot' => 5, 'target' => '3,65%', 'cascade' => null],
            ['nama' => 'Interest Bearing Debt dibanding EBITDA', 'bobot' => 3.2, 'target' => '4,44 Kali', 'cascade' => null],
            ['nama' => 'Interest Bearing Debt dibanding Invested Capital', 'bobot' => 3.2, 'target' => '80%', 'cascade' => null],
            ['nama' => 'Perbaikan Indikator Kinerja', 'bobot' => 1.6, 'target' => '90 poin', 'cascade' => null],
            ['nama' => 'CFO', 'bobot' => 5, 'target' => 'Rp. 42,60 Milyar', 'cascade' => null],
            ['nama' => 'Laba Bersih', 'bobot' => 5, 'target' => 'Rp. 10,20 Milyar', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Penyelesaian Rekomendasi Hasil Pemeriksaan', 'bobot' => 5, 'target' => '80%', 'cascade' => null],
            ['nama' => 'EBITDA Margin', 'bobot' => 5, 'target' => '8.01%', 'cascade' => null],
            ['nama' => 'Objek Audit Berdasarkan hasil identifikasi risiko (profil risiko)', 'bobot' => 15, 'target' => '100%', 'cascade' => 'Fully Cascaded'],
            ['nama' => 'Zero Temuan Major Hasil Audit Eksternal Sistem Manajemen', 'bobot' => 15, 'target' => '100% (Zero Temuan Major)', 'cascade' => 'Fully Cascaded'],
            ['nama' => 'Perolehan Opini Wajar Tanpa Pengecualian (WTP) pada Laporan Keuangan Audited', 'bobot' => 25, 'target' => '100%', 'cascade' => 'Fully Cascaded'],
        ]);
    }

    /** Didik Sudaryono (Staff Madya, TP03196) -- 11 KPI dari kolom VAM. */
    private function seedKpiDidik(string $nik): void
    {
        $this->seedDariVam($nik, [
            ['nama' => 'Pengendalian biaya operasional Dep SPI', 'bobot' => 4, 'target' => '100%', 'cascade' => 'Contributing'],
            ['nama' => 'Dampak koreksi dari laba tahun berjalan', 'bobot' => 2, 'target' => '90%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Stabilitas nilai ekuitas perusahaan', 'bobot' => 2, 'target' => '90%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Unit Cost Reduction', 'bobot' => 1, 'target' => '90%', 'cascade' => 'Contributing'],
            ['nama' => 'Realisasi biaya operasional non akrual Dep SPI', 'bobot' => 4, 'target' => '90%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Laba Bersih', 'bobot' => 4, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Monitoring Penyelesaian Rekomendasi Hasil Pemeriksaan', 'bobot' => 4, 'target' => '80%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Laporan Rencana Audit Tahunan (RAT)', 'bobot' => 18, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Laporan Hasil Audit (LHA)', 'bobot' => 20, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Audit Sistem Manajemen', 'bobot' => 16, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI)', 'bobot' => 15, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
        ]);
    }

    /** Ika Siswati (Staff Madya, TP11225) -- 11 KPI dari kolom VAM. */
    private function seedKpiIka(string $nik): void
    {
        $this->seedDariVam($nik, [
            ['nama' => '% Nilai Koreksi Unaudit terhadap Laba Tahun Berjalan', 'bobot' => 1, 'target' => '80%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Stabilitas nilai ekuitas perusahaan', 'bobot' => 1, 'target' => '80%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Laba Bersih', 'bobot' => 4, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Monitoring penyelesaian tindak lanjut rekomendasi hasil audit internal dan hasil audit induk perusahaan & management letter', 'bobot' => 3, 'target' => '80%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'EBITDA Margin', 'bobot' => 2, 'target' => '90%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Zero Temuan Major Hasil Audit Eksternal Sistem Manajemen', 'bobot' => 10, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Perolehan Opini Wajar Tanpa Pengecualian (WTP) pada Laporan Keuangan Audited', 'bobot' => 18, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Laporan Hasil Audit (LHA)', 'bobot' => 20, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI)', 'bobot' => 25, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Monitoring Tindak Lanjut arahan Direksi', 'bobot' => 15, 'target' => '80%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Penyelesaian Laporan Kegiatan Bulanan Dept. Satuan Pengawas Internal', 'bobot' => 10, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
        ]);
    }

    /** Pudika A (Staff Pemula, TP18367) -- 8 KPI dari kolom VAM. */
    private function seedKpiPudika(string $nik): void
    {
        $this->seedDariVam($nik, [
            ['nama' => 'Laba Bersih', 'bobot' => 2, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Peningkatan pengendalian internal', 'bobot' => 17, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Laporan Hasil Audit (LHA)', 'bobot' => 20, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Audit Sistem Manajemen', 'bobot' => 20, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI)', 'bobot' => 20, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Monitoring Tindak Lanjut arahan Pemegang Saham', 'bobot' => 10, 'target' => '80%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Monitoring Penyelesaian Tindak lanjut hasil audit Internal', 'bobot' => 15, 'target' => '80%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Penyelesaian Laporan Tahunan Dept. Satuan Pengawas Internal', 'bobot' => 8, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
        ]);
    }

    /** Mufidatul F.H (Staff Pemula, TP19411) -- 7 KPI dari kolom VAM. */
    private function seedKpiMufidatul(string $nik): void
    {
        $this->seedDariVam($nik, [
            ['nama' => 'Peningkatan pengendalian internal', 'bobot' => 15, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Laporan Hasil Audit (LHA)', 'bobot' => 20, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Audit Sistem Manajemen', 'bobot' => 18, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI)', 'bobot' => 20, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Monitoring Tindak Lanjut arahan Pemegang Saham', 'bobot' => 15, 'target' => '80%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Monitoring Penyelesaian Tindak lanjut hasil audit Internal', 'bobot' => 15, 'target' => '80%', 'cascade' => 'Partially Cascaded'],
            ['nama' => 'Penyelesaian Laporan Kegiatan Bulanan Dept. Satuan Pengawas Internal', 'bobot' => 10, 'target' => '100%', 'cascade' => 'Partially Cascaded'],
        ]);
    }
}
