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
        $pudika = $this->buatUser('TP18367', 'Pudika Argiyansari', $spi, $jabatanStaffPemula, 'Staff Pemula', 'user');
        $mufidatul = $this->buatUser('TP19411', 'Mufidatul Faridah Hanun', $spi, $jabatanStaffPemula, 'Staff Pemula', 'user');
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

        // urutan R/P Anno beda dari default (dicek ulang dari formulir AS.pdf).
        $this->kpiWajib($nik, 8, ['Reward', 'Punishment', 'Punishment', 'Reward/Punishment', 'Punishment', 'Reward/Punishment', 'Reward']);
    }

    /** Erfan Sucahyo Lukito (SVP, T2115300) -- dari formulir KPI Individu resminya (esl.pdf), 11 KPI. */
    private function seedKpiErfan(string $nik): void
    {
        $this->kpi($nik, 1, 'Pengendalian biaya operasional Dep SPI', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '100%', 'bobot' => 4,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi biaya Dep SPI sesuai dengan nilai RKAP.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Realisasi Thn Berjalan / Target Thn Berjalan × 100%. Realisasi biaya pada tahun pengukuran KPI dibandingkan anggaran biaya Dep SPI.',
        ]);
        $this->kpi($nik, 2, 'Sustainable Financial Position - a. Dampak koreksi dari laba tahun berjalan', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '90%', 'bobot' => 2,
            'polaritas' => 'Minimize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Nilai koreksi Laba Tahun Berjalan Audited terhadap target Tahun Berjalan.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => '(Laba unaudited - koreksi tahun berjalan) / Target laba tahun berjalan × 100%.',
        ]);
        $this->kpi($nik, 3, 'Sustainable Financial Position - b. Stabilitas nilai ekuitas perusahaan', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '90%', 'bobot' => 2,
            'polaritas' => 'Minimize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Terdapat pertumbuhan nilai Laba ditahan dibandingkan tahun sebelumnya.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Laba ditahan tahun berjalan / Laba ditahan tahun sebelumnya × 100%.',
        ]);
        $this->kpi($nik, 4, 'Sustainable Financial Position - c. Unit Cost Reduction', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '100%', 'bobot' => 1,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi biaya Dep SPI terhadap RKAP periode pengukuran.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Realisasi Thn Berjalan / Target Thn Berjalan × 100%.',
        ]);
        $this->kpi($nik, 5, 'Realisasi biaya operasional non akrual Dep SPI', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '90%', 'bobot' => 4,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi biaya Dep SPI dibandingkan dengan target/anggaran.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Realisasi Thn Berjalan / Target Thn Berjalan × 100%. Jika % pencapaian melampaui 110%, angka yang digunakan maksimal 110%. Target harus positif.',
        ]);
        $this->kpi($nik, 6, 'Laba Bersih', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => 'Rp10,2 miliar', 'bobot' => 5,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Laba Setelah Pajak sebesar Rp10,2 miliar.', 'tujuan_kpi' => null, 'tipe_validitas' => 'SISTEM',
            'formula_penilaian' => 'Realisasi Thn x / Target Thn x × 100%.',
        ]);
        $this->kpi($nik, 7, 'Monitoring Penyelesaian Rekomendasi Hasil Pemeriksaan', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '80%', 'bobot' => 4,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi tindak lanjut rekomendasi audit internal/eksternal dengan kategori "selesai" dibandingkan dengan total rekomendasi. Rekomendasi yang dipantau adalah rekomendasi audit internal yang terbit tahun lalu (Y-1); Rekomendasi KAP tahun lalu (Y-1) yang laporannya terbit tahun berjalan dan Rekomendasi audit eksternal lainnya yang terbit tahun lalu dan tahun berjalan.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'A / B × 100%. A = Realisasi tindak lanjut rekomendasi audit internal/eksternal dengan kategori "Selesai" pada periode pengukuran. B = Total rekomendasi dari auditor internal/eksternal perusahaan yang dipantau pada periode pengukuran.',
        ]);
        $this->kpi($nik, 8, 'EBITDA Margin', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '8,01%', 'bobot' => 3,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi EBITDA Margin dibanding target RKAP 2026.', 'tujuan_kpi' => null, 'tipe_validitas' => 'SISTEM',
            'formula_penilaian' => 'EBITDA Margin = ((A – B – C + D + E + F + G) ÷ A) × 100. A=Revenue, B=COGS, C=Operating Expenses, D=Depreciation Expenses, E=Amortization Expenses, F=Gain (loss) on Forex, G=Income from Associated Entities and Joint Venture.',
        ]);
        $this->kpi($nik, 9, 'Ketepatan penggunaan anggaran Dep SPI', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '100%', 'bobot' => 3,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi biaya Dep SPI terhadap RKAP periode pengukuran.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Realisasi Thn Berjalan / Target Thn Berjalan × 100%.',
        ]);
        $this->kpi($nik, 10, 'Objek Audit Berdasarkan hasil identifikasi risiko (profil risiko) perusahaan', [
            'sub' => 'KPI Strategis Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '100%', 'bobot' => 15,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Penetapan Objek Audit pada RAT 2026 disetujui oleh Direktur Utama dan objek audit masuk dalam risk register Perusahaan.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Objek audit dalam profil risiko / Total objek audit RAT 2026 × 100%.',
        ]);
        $this->kpi($nik, 11, 'Temuan Hasil Audit Eksternal Sistem Manajemen', [
            'sub' => 'KPI Strategis Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Jumlah', 'bobot' => 15,
            'polaritas' => 'Minimize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Minimalisasi temuan major hasil eksternal audit sistem manajemen, yang dapat gagal memperoleh sertifikasi baik pada periode surveillance dan renewal.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Zero temuan major (100%). 1-2 temuan major (70%). 3-4 temuan major (30%). ≥5 temuan major (0%).',
        ]);
        $this->kpi($nik, 12, 'Opini Laporan Keuangan tahun buku 2026 Audited', [
            'sub' => 'KPI Strategis Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '100%', 'bobot' => 25,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Laporan Auditor Independen (LAI) tahun 2026 dengan Opini Wajar Tanpa Pengecualian (WTP).', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Opini WTP (100%). Opini WTP Dengan Paragraf Penjelas/WTP-DPP (80%). Opini WDP (60%). Opini TW (40%). Opini TMP (20%).',
        ]);
        $this->kpi($nik, 13, 'Peningkatan pengendalian internal', [
            'sub' => 'KPI Strategis Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '100%', 'bobot' => 17,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Perbaikan Prosedur atas Rekomendasi Hasil Internal Audit.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => '≥3 SOP (100%). 2 SOP (75%). 1 SOP (50%). Tidak terdapat perbaikan SOP (0%).',
        ]);

        $this->kpiWajib($nik, 14);
    }

    /** Didik Sudaryono (Staff Madya, TP03196) -- dari formulir KPI Individu resminya (DS.pdf), 11 KPI. */
    private function seedKpiDidik(string $nik): void
    {
        $this->kpi($nik, 1, 'Pengendalian biaya operasional Dep SPI', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '100%', 'bobot' => 3,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi biaya Dep SPI sesuai dengan nilai RKAP.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Realisasi Thn Berjalan / Target Thn Berjalan × 100%.',
        ]);
        $this->kpi($nik, 2, 'Realisasi biaya operasional non akrual Dep SPI', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '90%', 'bobot' => 2,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi biaya Dep SPI dibandingkan dengan target/anggaran.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Realisasi Thn Berjalan / Target Thn Berjalan × 100%. Jika % pencapaian melampaui 110%, angka yang digunakan maksimal 110%. Target harus positif.',
        ]);
        $this->kpi($nik, 3, 'Laba Bersih', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '100%', 'bobot' => 4,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Laba Setelah Pajak.', 'tujuan_kpi' => null, 'tipe_validitas' => 'SISTEM',
            'formula_penilaian' => 'Realisasi Thn x / Target Thn x × 100%.',
        ]);
        $this->kpi($nik, 4, 'Ketepatan penggunaan anggaran Dep SPI', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '80%', 'bobot' => 2,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi biaya Dep SPI terhadap RKAP periode pengukuran.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Realisasi Thn Berjalan / Target Thn Berjalan × 100%.',
        ]);
        $this->kpi($nik, 5, 'Objek Audit Berdasarkan hasil indentifikasi risiko (profil risiko) perusahaan', [
            'sub' => 'KPI Strategis Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '100%', 'bobot' => 10,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Penetapan Objek Audit pada RAT 2026 disetujui oleh Direktur Utama dan aktivitas objek audit masuk dalam risk register Perusahaan.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Objek audit dalam profil risiko / Total objek audit RAT 2026 × 100%.',
        ]);
        $this->kpi($nik, 6, 'Zero Temuan Major Hasil Audit Eksternal Sistem Manajemen', [
            'sub' => 'KPI Strategis Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Zero Temuan Major', 'bobot' => 10,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Minimalisir temuan major hasil audit sistem manajemen oleh auditor eksternal.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Zero temuan major (100%). 1-2 temuan major (70%). 3-4 temuan major (30%). ≥5 temuan major (0%).',
        ]);
        $this->kpi($nik, 7, 'Peningkatan pengendalian internal', [
            'sub' => 'KPI Strategis Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '100%', 'bobot' => 15,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Perbaikan Prosedur atas Rekomendasi Hasil Internal Audit.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => '≥3 SOP (100%). 2 SOP (75%). 1 SOP (50%). Tidak terdapat perbaikan SOP (0%).',
        ]);
        $this->kpi($nik, 8, 'Laporan Hasil Audit (LHA) tahun 2026', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '10 LHA', 'bobot' => 20,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Akumulasi', 'frekuensi' => 'Yearly',
            'definisi' => 'Pelaksanaan audit sesuai target Rencana Audit Tahunan (RAT) berdasarkan Laporan Hasil Audit (LHA) sebanyak 10 LHA.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Jumlah Laporan Hasil Audit (LHA) yang terbit / Target Laporan Hasil Audit (LHA).',
        ]);
        $this->kpi($nik, 9, 'Laporan Keuangan Audited', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI) di tanggal 30 Juni tahun berikutnya.', 'bobot' => 15,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI) di tanggal 30 Juni tahun berikutnya.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'LAI selesai tepat waktu (100%). Selesai 1-7 hari dari target (75%). Selesai 8-14 hari dari target (50%). Selesai >14 hari dari target (25%).',
        ]);
        $this->kpi($nik, 10, 'Monitoring Tindak Lanjut arahan Pemegang Saham', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Penyelesaian rekomendasi arahan RUPS Kinerja 2025 & RUPS RKAP 2026 (triwulan)', 'bobot' => 10,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Quarterly',
            'definisi' => 'Penyelesaian rekomendasi arahan RUPS Kinerja 2025 & RUPS RKAP 2026 (triwulan).', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Arahan RUPS yang selesai ditindaklanjuti / Total Arahan RUPS × 100%.',
        ]);
        $this->kpi($nik, 11, 'Penyelesaian Laporan Kegiatan Bulanan', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Laporan Kinerja bulanan Dept. Satuan Pengawas Internal disampaikan kepada Direktur Utama max. tgl 15 bulan berikutnya', 'bobot' => 9,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Monthly',
            'definisi' => 'Laporan Kinerja bulanan Dept. Satuan Pengawas Internal disampaikan kepada Direktur Utama max. tgl 15 bulan berikutnya.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Laporan Kegiatan selesai tepat waktu hingga 5 hari dari target (100%). Selesai 6-8 hari dari target (75%). Selesai 9-11 hari dari target (50%). Selesai ≥12 hari dari target (25%).',
        ]);

        $this->kpiWajib($nik, 12);
    }

    /** Ika Siswati (Staff Madya, TP11225) -- dari formulir KPI Individu resminya (ik.pdf), 12 KPI. */
    private function seedKpiIka(string $nik): void
    {
        $this->kpi($nik, 1, 'Pengendalian biaya operasional Dep SPI', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '100%', 'bobot' => 3,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi biaya Dep SPI sesuai dengan nilai RKAP.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Realisasi Thn Berjalan / Target Thn Berjalan × 100%. Jika % pencapaian melampaui 110%, angka yang digunakan maksimal 110%. Target harus positif.',
        ]);
        $this->kpi($nik, 2, 'a. Dampak koreksi dari laba tahun berjalan', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '90%', 'bobot' => 1,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Nilai koreksi Laba Tahun Berjalan Audited terhadap target Tahun Berjalan.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => '(Laba unaudited - koreksi tahun berjalan) / Target laba tahun berjalan × 100%.',
        ]);
        $this->kpi($nik, 3, 'b. Stabilitas nilai ekuitas perusahaan', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '90%', 'bobot' => 1,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Terdapat pertumbuhan nilai laba ditahan dibandingkan tahun sebelumnya.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Laba ditahan tahun berjalan / Laba ditahan tahun sebelumnya × 100%.',
        ]);
        $this->kpi($nik, 4, 'Laba Bersih', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '100%', 'bobot' => 4,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Laba Setelah Pajak.', 'tujuan_kpi' => null, 'tipe_validitas' => 'SISTEM',
            'formula_penilaian' => 'Realisasi Thn x / Target Thn x × 100%.',
        ]);
        $this->kpi($nik, 5, 'Monitoring penyelesaian tindak lanjut rekomendasi hasil audit internal dan hasil audit induk perusahaan & management letter', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '80%', 'bobot' => 3,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi tindak lanjut rekomendasi audit internal/eksternal dengan kategori "selesai" dibandingkan dengan total rekomendasi.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'A / B × 100%. A = Realisasi tindak lanjut rekomendasi audit internal/eksternal dengan kategori "Selesai" pada periode pengukuran. B = Total rekomendasi dari auditor internal/eksternal perusahaan yang dipantau pada periode pengukuran.',
        ]);
        $this->kpi($nik, 6, 'EBITDA Margin', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '8,01%', 'bobot' => 2,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Mengukur besar keuntungan operasional perusahaan dibandingkan dengan pendapatan di periode pengukuran sebesar 8,01%.', 'tujuan_kpi' => null, 'tipe_validitas' => 'SISTEM',
            'formula_penilaian' => 'EBITDA Margin = ((A – B – C + D + E + F + G) ÷ A) × 100. A=Revenue, B=COGS, C=Operating Expenses, D=Depreciation Expenses, E=Amortization Expenses, F=Gain (loss) on Forex, G=Income from Associated Entities and Joint Venture.',
        ]);
        $this->kpi($nik, 7, 'Objek Audit Berdasarkan hasil indentifikasi risiko (profil risiko) perusahaan', [
            'sub' => 'KPI Strategis Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '100%', 'bobot' => 10,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Penetapan Objek Audit pada RAT 2026 disetujui oleh Direktur Utama dan aktivitas objek audit masuk dalam risk register Perusahaan.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Objek audit dalam profil risiko / Total objek audit RAT 2026 × 100%.',
        ]);
        $this->kpi($nik, 8, 'Zero Temuan Major Hasil Audit Eksternal Sistem Manajemen', [
            'sub' => 'KPI Strategis Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Zero Temuan Major', 'bobot' => 13,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Minimalisir temuan major hasil audit sistem manajemen oleh auditor eksternal.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Zero temuan major (100%). 1-2 temuan major (70%). 3-4 temuan major (30%). ≥5 temuan major (0%).',
        ]);
        $this->kpi($nik, 9, 'Perolehan Opini Wajar Tanpa Pengecualian (WTP) pada Laporan Keuangan Audited', [
            'sub' => 'KPI Strategis Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '100%', 'bobot' => 18,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Laporan Auditor Independen (LAI) tahun 2026 dengan Opini Wajar Tanpa Pengecualian (WTP).', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Opini WTP (100%). Opini WTP Dengan Paragraf Penjelas/WTP-DPP (80%). Opini WDP (60%). Opini TW (40%). Opini TMP (20%).',
        ]);
        $this->kpi($nik, 10, 'Peningkatan pengendalian internal', [
            'sub' => 'KPI Strategis Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '100%', 'bobot' => 15,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Perbaikan Prosedur atas Rekomendasi Hasil Internal Audit.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => null,
        ]);
        $this->kpi($nik, 11, 'Laporan Hasil Audit (LHA) tahun 2026', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '10 LHA', 'bobot' => 20,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Akumulasi', 'frekuensi' => 'Yearly',
            'definisi' => 'Pelaksanaan audit sesuai target Rencana Audit Tahunan (RAT) berdasarkan Laporan Hasil Audit (LHA) sebanyak 10 LHA.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Jumlah Laporan Hasil Audit (LHA) yang terbit / Target Laporan Hasil Audit (LHA).',
        ]);
        $this->kpi($nik, 12, 'Penyelesaian Laporan Kegiatan Bulanan', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Laporan Kinerja bulanan Dept. Satuan Pengawas Internal disampaikan kepada Direktur Utama max. tgl 15 bulan berikutnya', 'bobot' => 10,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Monthly',
            'definisi' => 'Laporan Kinerja bulanan Dept. Satuan Pengawas Internal disampaikan kepada Direktur Utama max. tgl 15 bulan berikutnya.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Laporan Kegiatan selesai tepat waktu hingga 5 hari dari target (100%). Selesai 6-8 hari dari target (75%). Selesai 9-11 hari dari target (50%). Selesai ≥12 hari dari target (25%).',
        ]);

        $this->kpiWajib($nik, 13);
    }

    /** Pudika Argiyansari (Staff Pemula, TP18367) -- dari formulir KPI Individu resminya (PA.pdf), 8 KPI. */
    private function seedKpiPudika(string $nik): void
    {
        $this->kpi($nik, 1, 'Sustainable Financial Position - c. Unit Cost Reduction', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '90%', 'bobot' => 1,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi biaya Dep SPI dibandingkan dengan target/anggaran.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Target Thn x / Realisasi Thn x × 100%.',
        ]);
        $this->kpi($nik, 2, 'Realisasi biaya operasional non akrual Dep SPI', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '90%', 'bobot' => 3,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi biaya Dep SPI terhadap RKAP periode pengukuran.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Biaya realisasi bukan merupakan biaya akrual.',
        ]);
        $this->kpi($nik, 3, 'Laba Bersih', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => '100%', 'bobot' => 2,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Laba Setelah Pajak.', 'tujuan_kpi' => null, 'tipe_validitas' => 'SISTEM',
            'formula_penilaian' => 'Realisasi Thn x / Target Thn x × 100%.',
        ]);
        $this->kpi($nik, 4, 'Laporan Rencana Audit Tahunan (RAT) tahun 2026', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '100%', 'bobot' => 18,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Penyusunan Rencana Audit Tahunan (RAT) berbasis risiko tahun 2026 dengan target penyelesaian pada tanggal 31 Maret tahun berjalan.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'RAT selesai tepat waktu hingga 14 hari dari target (100%). Selesai 15-29 hari dari target (75%). Selesai 30-44 hari dari target (50%). Selesai ≥45 hari dari target (25%).',
        ]);
        $this->kpi($nik, 5, 'Laporan Hasil Audit (LHA) tahun 2026', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '10 LHA', 'bobot' => 20,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Akumulasi', 'frekuensi' => 'Yearly',
            'definisi' => 'Pelaksanaan audit sesuai target Rencana Audit Tahunan (RAT) berdasarkan Laporan Hasil Audit (LHA) sebanyak 10 LHA.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Jumlah Laporan Hasil Audit (LHA) yang terbit / Target Laporan Hasil Audit (LHA).',
        ]);
        $this->kpi($nik, 6, 'Audit Sistem Manajemen', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Ketepatan pelaksanaan dan penyelesaian Laporan Audit Sistem Manajemen dalam waktu 4 (empat) minggu atau 1 (satu) bulan', 'bobot' => 16,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Ketepatan pelaksanaan dan penyelesaian Laporan Audit Sistem Manajemen dalam waktu 4 (empat) minggu atau 1 (satu) bulan.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Audit SM selesai ≤1 bulan (100%). Selesai 1-7 hari dari target (75%). Selesai 8-14 hari dari target (50%). Selesai >14 hari dari target (25%).',
        ]);
        $this->kpi($nik, 7, 'Laporan Keuangan Audited', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI) di tanggal 30 Juni tahun berikutnya.', 'bobot' => 25,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI) di tanggal 30 Juni tahun berikutnya.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'LAI selesai tepat waktu (100%). Selesai 1-7 hari dari target (75%). Selesai 8-14 hari dari target (50%). Selesai >14 hari dari target (25%).',
        ]);
        $this->kpi($nik, 8, 'Monitoring penyelesaian Tindak lanjut Management letter dan hasil audit Internal', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '80%', 'bobot' => 15,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi tindak lanjut rekomendasi audit internal/eksternal dengan kategori "selesai" dibandingkan dengan total rekomendasi.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'A / B × 100%. A = Realisasi tindak lanjut rekomendasi audit internal/eksternal dengan kategori "Selesai" pada periode pengukuran. B = Total rekomendasi dari auditor internal/eksternal perusahaan yang dipantau pada periode pengukuran.',
        ]);

        // urutan R/P Pudika beda dari default (dicek ulang dari formulir PA.pdf).
        $this->kpiWajib($nik, 9, ['Punishment', 'Punishment', 'Reward/Punishment', 'Reward', 'Reward/Punishment', 'Punishment', 'Reward']);
    }

    /** Mufidatul Faridah Hanun (Staff Pemula, TP19411) -- dari formulir KPI Individu resminya (mfh.pdf), 7 KPI. */
    private function seedKpiMufidatul(string $nik): void
    {
        $this->kpi($nik, 1, 'Laba Bersih', [
            'sub' => 'KPI Cascade', 'tipe_kpi' => 'Teknis Unit Kerja', 'target' => 'Realisasi Nilai Laba Bersih dibanding Target RKAP 2026', 'bobot' => 2,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Parent Cascading', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Laba Setelah Pajak.', 'tujuan_kpi' => null, 'tipe_validitas' => 'SISTEM',
            'formula_penilaian' => 'Realisasi Thn x / Target Thn x × 100%. Jika % pencapaian melampaui 110%, angka yang digunakan maksimal 110%. Target harus positif.',
        ]);
        $this->kpi($nik, 2, 'Laporan Hasil Audit (LHA) tahun 2026', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => '10 LHA', 'bobot' => 20,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Akumulasi', 'frekuensi' => 'Yearly',
            'definisi' => 'Pelaksanaan audit sesuai target Rencana Audit Tahunan (RAT) berdasarkan Laporan Hasil Audit (LHA) sebanyak 10 LHA.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Jumlah Laporan Hasil Audit (LHA) yang terbit / Target Laporan Hasil Audit (LHA).',
        ]);
        $this->kpi($nik, 3, 'Audit Sistem Manajemen', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Ketepatan pelaksanaan dan penyelesaian Laporan Audit Sistem Manajemen dalam waktu 4 (empat) minggu atau 1 (satu) bulan', 'bobot' => 20,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Ketepatan pelaksanaan dan penyelesaian Laporan Audit Sistem Manajemen dalam waktu 4 (empat) minggu atau 1 (satu) bulan.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'Audit SM selesai ≤1 bulan (100%). Selesai 1-7 hari dari target (75%). Selesai 8-14 hari dari target (50%). Selesai >14 hari dari target (25%).',
        ]);
        $this->kpi($nik, 4, 'Laporan Keuangan Audited', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI) di tanggal 30 Juni tahun berikutnya.', 'bobot' => 20,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Ketepatan waktu penyelesaian Laporan Auditor Independen (LAI) di tanggal 30 Juni tahun berikutnya.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'LAI selesai tepat waktu (100%). Selesai 1-7 hari dari target (75%). Selesai 8-14 hari dari target (50%). Selesai >14 hari dari target (25%).',
        ]);
        $this->kpi($nik, 5, 'Monitoring Tindak Lanjut arahan Direksi', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Penyelesaian rekomendasi Arahan Direksi pada rapat anggaran (bulanan)', 'bobot' => 15,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Monthly',
            'definisi' => 'Penyelesaian rekomendasi Arahan Direksi pada rapat anggaran (bulanan).', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'A / B × 100%.',
        ]);
        $this->kpi($nik, 6, 'Monitoring penyelesaian Tindak hasil audit Internal', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Realisasi tindak lanjut rekomendasi audit internal yang terbit tahun lalu (Y-1) dengan kategori "selesai" dibandingkan dengan total rekomendasi', 'bobot' => 15,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Rata-rata', 'frekuensi' => 'Yearly',
            'definisi' => 'Realisasi tindak lanjut rekomendasi audit internal yang terbit tahun lalu (Y-1) dengan kategori "selesai" dibandingkan dengan total rekomendasi.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => 'A / B × 100%. A = Realisasi tindak lanjut rekomendasi audit internal dengan kategori "Selesai" pada periode pengukuran. B = Total rekomendasi dari auditor internal/eksternal perusahaan yang dipantau pada periode pengukuran.',
        ]);
        $this->kpi($nik, 7, 'Penyelesaian Laporan Tahunan Dept. Satuan Pengawas Internal', [
            'sub' => 'KPI Operasional Unit', 'tipe_kpi' => 'Teknis Individu', 'target' => 'Laporan Kinerja SPI tahun sebelumnya (Y-1), target 31 Maret 2025', 'bobot' => 8,
            'polaritas' => 'Maximize', 'tipe_cascade' => 'Direct', 'tipe_target_bulanan' => 'Take Last Known', 'frekuensi' => 'Yearly',
            'definisi' => 'Laporan Kinerja SPI tahun sebelumnya (Y-1), target 31 Maret 2025.', 'tujuan_kpi' => null, 'tipe_validitas' => 'DOKUMEN',
            'formula_penilaian' => null,
        ]);

        $this->kpiWajib($nik, 8);
    }

    /**
     * 7 KPI Wajib -- definisi sama untuk semua karyawan SPI (dicek ulang lewat 6 formulir PDF
     * lengkap, isi identik). Bobotnya tidak tercantum eksplisit di dokumen manapun (dikonfirmasi
     * user, bukan asumsi) -- diisi 0 + catatan menunggu HR/atasan. Kolom Reward/Punishment ADA
     * di dokumen (skema konsekuensi, bukan bobot) -- dicatat di definisi. Urutan Reward/Punishment
     * SAMA untuk Erfan/Didik/Ika/Mufidatul, tapi BEDA untuk Pudika & Anno (dicek ulang dari
     * formulir masing-masing) -- makanya bisa di-override lewat $rewardPunishmentOverride.
     *
     * @param  list<string>|null  $rewardPunishmentOverride  urutan R/P pengganti default, 7 item searah $kpiWajib di bawah.
     */
    private function kpiWajib(string $nik, int $noUrutAwal, ?array $rewardPunishmentOverride = null): void
    {
        // definisi -- sama persis di semua 6 formulir.
        $kpiWajib = [
            'Zero Indisipliner' => 'Tingkat kepatuhan kedisiplinan pegawai yang diukur dari jumlah kasus tindakan indisipliner/pelanggaran kedisiplinan yang terverifikasi dalam periode penilaian (berdasarkan mekanisme verifikasi internal seperti hasil pemeriksaan/keputusan disiplin).',
            'Zero Accident' => 'Jumlah kecelakaan kerja (accident) yang terjadi pada periode penilaian, yang tercatat dan divalidasi sesuai standar K3/SHE organisasi. Dihitung berdasarkan jumlah kejadian kecelakaan kerja dan/atau kejadian PAK pada periode penilaian sesuai kategori yang ditetapkan perusahaan.',
            'Learning Effectiveness' => 'Mengukur total waktu training yang digunakan dalam satu periode penilaian sesuai dengan kebutuhan peningkatan kompetensi karyawan.',
            'Performance Management Compliance' => 'Kepatuhan penerapan siklus performance management (penyusunan target, review berkala, penilaian, rating, approval) sesuai SOP/timeline. Persentase tingkat kepatuhan terhadap proses penilaian kinerja pada suatu periode, yang diukur dari seberapa banyak formulir penilaian yang memenuhi kriteria valid dibandingkan dengan total formulir yang diserahkan/dikumpulkan.',
            'Compliance Commitment' => 'Tingkat kepatuhan unit terhadap penerapan dan pelaksanaan kebijakan/ketentuan GCG yang ditetapkan (Kebijakan GCG, Whistleblowing) yang dibuktikan dengan pakta integritas karyawan.',
            'Risk Management Compliance' => 'Kepatuhan penerapan risk management unit kerja sebagai Risk Owner (penyusunan identifikasi risiko, review berkala, asesmen risiko) sesuai SOP/timeline. Persentase tingkat kepatuhan terhadap proses penilaian risk management complience pada satu periode.',
            'Corporate Innovation Contribution' => 'Mengukur besarnya keterlibatan inovasi karyawan pada periode penilaian serta persentase kontribusi inovasi perusahaan yang berhasil/terverifikasi sesuai kriteria yang ditetapkan pada periode penilaian.',
        ];

        // urutan default -- berlaku utk Erfan, Didik, Ika, Mufidatul.
        $rewardPunishmentDefault = ['Punishment', 'Punishment', 'Reward', 'Reward/Punishment', 'Punishment', 'Reward/Punishment', 'Reward'];
        $rewardPunishmentList = $rewardPunishmentOverride ?? $rewardPunishmentDefault;

        $noUrut = $noUrutAwal;
        $i = 0;
        foreach ($kpiWajib as $nama => $definisi) {
            $rewardPunishment = $rewardPunishmentList[$i];
            $i++;
            $this->kpi($nik, $noUrut, $nama, [
                'sub' => 'KPI Wajib',
                'tipe_kpi' => 'Kepemimpinan',
                'target' => null,
                'bobot' => 0,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Take Last Known',
                'frekuensi' => 'Yearly',
                'definisi' => $definisi." [{$rewardPunishment}] [Bobot belum ditentukan, menyusul dari HR/atasan]",
                'tujuan_kpi' => null,
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => null,
            ]);
            $noUrut++;
        }
    }
}
