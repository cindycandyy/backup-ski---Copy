<?php

namespace Tests\Feature;

use App\Models\KpiIndividu;
use App\Models\User;
use App\Services\KpiExcelParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportKpiSendiriTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $fileSementara = [];

    protected function tearDown(): void
    {
        foreach ($this->fileSementara as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->fileSementara = [];

        parent::tearDown();
    }

    /**
     * Buat UploadedFile .xlsx dari daftar sheet [namaSheet => [alamatSel => nilai]].
     *
     * @param  array<string, array<string, mixed>>  $sheets
     */
    private function buatFileXlsx(array $sheets, string $namaFile = 'formulir-kpi.xlsx'): UploadedFile
    {
        $buku = new Spreadsheet;
        $buku->removeSheetByIndex(0);

        foreach ($sheets as $judul => $sel) {
            $sheet = $buku->createSheet();
            $sheet->setTitle($judul);
            foreach ($sel as $alamat => $nilai) {
                $sheet->setCellValue($alamat, $nilai);
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'kpi_sendiri_').'.xlsx';
        (new Xlsx($buku))->save($path);
        $buku->disconnectWorksheets();
        $this->fileSementara[] = $path;

        return new UploadedFile(
            $path,
            $namaFile,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    /**
     * Header standar format 'section' (baris 7 + 9) + identitas C4/D4 + judul B1.
     *
     * @param  array<string, mixed>  $tambahan
     * @return array<string, mixed>
     */
    private function templateSheetSection(string $nik, array $tambahan = [], int $periode = 2026): array
    {
        return array_merge([
            'B1' => "FORMULIR KEY PERFORMANCE INDICATORS (KPI) TAHUN {$periode}",
            'C4' => ': Karyawan Contoh',
            'D4' => "/ {$nik}",
            'A7' => 'NO',
            'B7' => "KPI TAHUN {$periode}",
            'D7' => 'DEFINISI',
            'E7' => 'FORMULASI',
            'F7' => 'KRITERIA PENILAIAN',
            'G7' => 'SATUAN',
            'H7' => 'BOBOT',
            'I7' => 'POLARITAS',
            'J7' => 'PERIODE PENILAIAN',
            'M7' => 'TARGET',
            'N7' => 'PENILAIAN',
            'M9' => $periode,
            'N9' => 4,
            'O9' => 3,
            'P9' => 2,
            'Q9' => 1,
        ], $tambahan);
    }

    public function test_pratinjau_tidak_menyimpan_dan_mengembalikan_ringkasan(): void
    {
        $user = User::factory()->create(['nik' => 'TP10001']);

        $file = $this->buatFileXlsx([
            'Karyawan' => $this->templateSheetSection('TP10001', [
                'B10' => 'KPI CASCADE',
                'A11' => '1', 'B11' => 'Laba Bersih', 'H11' => 0.4, 'J11' => 'Tahunan', 'M11' => '100%',
                'B12' => 'KPI STRATEGIS UNIT',
                'A13' => '2', 'B13' => 'Ketepatan Laporan', 'H13' => 0.4, 'J13' => 'Bulanan', 'M13' => '100%',
                'B14' => 'KPI WAJIB',
                'A15' => '1', 'B15' => 'Kepatuhan Kehadiran', 'D15' => 'Hadir tepat waktu', 'F15' => 'Punishment',
            ]),
        ]);

        $response = $this->actingAs($user)->postJson(route('kpi.impor'), [
            'file' => $file,
            'konfirmasi' => 0,
        ]);

        $response->assertOk()
            ->assertJsonPath('pesan', 'ok')
            ->assertJsonPath('periode', 2026)
            ->assertJsonPath('jumlah_kpi', 2)
            ->assertJsonPath('total_bobot', 80)
            ->assertJsonCount(3, 'daftar');

        $this->assertContains('Total bobot 80% (belum 100%)', $response->json('warning'));
        $this->assertSame(0, KpiIndividu::count());
    }

    public function test_simpan_mengimpor_sheet_nik_sendiri_dengan_status_approval_sesuai(): void
    {
        $user = User::factory()->create(['nik' => 'TP10002']);

        $file = $this->buatFileXlsx([
            'Orang Lain' => $this->templateSheetSection('TP99999', [
                'B10' => 'KPI CASCADE',
                'A11' => '1', 'B11' => 'KPI Orang Lain', 'H11' => 1.0, 'J11' => 'Tahunan', 'M11' => '100%',
            ]),
            'Milik Sendiri' => $this->templateSheetSection('tp.10 002', [
                'B10' => 'KPI CASCADE',
                'A11' => '1', 'B11' => 'Pertumbuhan Pendapatan', 'H11' => 0.6, 'J11' => 'Bulanan', 'M11' => '100%',
                'B12' => 'KPI STRATEGIS UNIT',
                'A13' => '2', 'B13' => 'Efisiensi Biaya', 'H13' => 0.4, 'J13' => 'Tahunan', 'M13' => '95%',
                'B14' => 'KPI WAJIB',
                'A15' => '1', 'B15' => 'Integritas', 'D15' => 'Tanpa pelanggaran', 'F15' => 'Punishment',
            ]),
        ]);

        $this->actingAs($user)->postJson(route('kpi.impor'), [
            'file' => $file,
            'konfirmasi' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('pesan', 'berhasil')
            ->assertJsonPath('jumlah', 3);

        $semua = KpiIndividu::orderBy('id')->get();
        $this->assertCount(3, $semua);
        $this->assertSame(['TP10002', 'TP10002', 'TP10002'], $semua->pluck('karyawan_id')->all());
        $this->assertSame(['Pertumbuhan Pendapatan', 'Efisiensi Biaya', 'Integritas'], $semua->pluck('nama')->all());
        $this->assertSame(['menunggu_atasan', 'menunggu_atasan', 'aktif'], $semua->pluck('status_approval')->all());
    }

    public function test_file_milik_nik_lain_ditolak_dan_tidak_menyimpan_apa_pun(): void
    {
        $user = User::factory()->create(['nik' => 'TP10003']);
        $admin = User::factory()->admin()->create(['nik' => 'TP10004']);

        $file = $this->buatFileXlsx([
            'Karyawan Lain' => $this->templateSheetSection('TP99999', [
                'B10' => 'KPI CASCADE',
                'A11' => '1', 'B11' => 'KPI Rahasia Orang Lain', 'H11' => 1.0, 'J11' => 'Tahunan', 'M11' => '100%',
            ]),
        ]);

        $this->actingAs($user)->postJson(route('kpi.impor'), [
            'file' => $file,
            'konfirmasi' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('pesan', 'gagal')
            ->assertJsonPath('error', 'NIK di file tidak sesuai akun Anda');

        // Admin di halaman ini juga hanya boleh mengimpor untuk NIK dirinya sendiri.
        $fileAdmin = $this->buatFileXlsx([
            'Karyawan Lain' => $this->templateSheetSection('TP99999', [
                'B10' => 'KPI CASCADE',
                'A11' => '1', 'B11' => 'KPI Orang Lain', 'H11' => 1.0, 'J11' => 'Tahunan', 'M11' => '100%',
            ]),
        ]);

        $this->actingAs($admin)->postJson(route('kpi.impor'), [
            'file' => $fileAdmin,
            'konfirmasi' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error', 'NIK di file tidak sesuai akun Anda');

        $this->assertSame(0, KpiIndividu::count());
    }

    public function test_user_yang_sudah_punya_kpi_pada_periode_tersebut_ditolak(): void
    {
        $user = User::factory()->create(['nik' => 'TP10005']);

        KpiIndividu::create([
            'karyawan_id' => $user->nik,
            'no_urut' => '1',
            'nama' => 'KPI Existing',
            'tipe_kpi' => 'Teknis Individu',
            'bobot' => 50,
            'polaritas' => 'Maximize',
            'frekuensi' => 'Yearly',
            'tipe_validitas' => 'DOKUMEN',
            'status' => 'aktif',
            'status_approval' => 'menunggu_atasan',
            'periode' => 2026,
        ]);

        $file = $this->buatFileXlsx([
            'Karyawan' => $this->templateSheetSection('TP10005', [
                'B10' => 'KPI CASCADE',
                'A11' => '1', 'B11' => 'KPI Baru', 'H11' => 0.5, 'J11' => 'Tahunan', 'M11' => '100%',
            ]),
        ]);

        $this->actingAs($user)->postJson(route('kpi.impor'), [
            'file' => $file,
            'konfirmasi' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('pesan', 'gagal')
            ->assertJsonPath('error', 'Anda sudah punya KPI periode 2026. Hapus dulu atau ubah manual / hubungi admin.');

        $this->assertSame(1, KpiIndividu::count());
    }

    public function test_total_bobot_melebihi_100_ditolak(): void
    {
        $user = User::factory()->create(['nik' => 'TP10006']);

        $file = $this->buatFileXlsx([
            'Karyawan' => $this->templateSheetSection('TP10006', [
                'B10' => 'KPI CASCADE',
                'A11' => '1', 'B11' => 'KPI Satu', 'H11' => 0.7, 'J11' => 'Tahunan', 'M11' => '100%',
                'A12' => '2', 'B12' => 'KPI Dua', 'H12' => 0.5, 'J12' => 'Tahunan', 'M12' => '100%',
            ]),
        ]);

        $this->actingAs($user)->postJson(route('kpi.impor'), [
            'file' => $file,
            'konfirmasi' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('pesan', 'gagal')
            ->assertJsonStructure(['errors' => ['bobot']]);

        $this->assertSame(0, KpiIndividu::count());
    }

    public function test_file_bukan_xlsx_ditolak(): void
    {
        $user = User::factory()->create(['nik' => 'TP10007']);

        $fileCsv = UploadedFile::fake()->createWithContent('kpi.csv', "no,nama,bobot\n1,Tes,100\n");

        $this->actingAs($user)->postJson(route('kpi.impor'), [
            'file' => $fileCsv,
            'konfirmasi' => 0,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }

    public function test_guest_tidak_login_ditolak(): void
    {
        $file = $this->buatFileXlsx([
            'Karyawan' => $this->templateSheetSection('TP10008', [
                'B10' => 'KPI CASCADE',
                'A11' => '1', 'B11' => 'KPI Satu', 'H11' => 1.0, 'J11' => 'Tahunan', 'M11' => '100%',
            ]),
        ]);

        $this->postJson(route('kpi.impor'), [
            'file' => $file,
            'konfirmasi' => 0,
        ])->assertStatus(401);
    }

    public function test_deteksi_format_mengenali_keempat_format_dan_menolak_format_tak_dikenal(): void
    {
        $parser = app(KpiExcelParser::class);

        $buku = new Spreadsheet;
        $buku->removeSheetByIndex(0);

        // 1. section
        $sSection = $buku->createSheet()->setTitle('Section');
        foreach ($this->templateSheetSection('TP1', ['B10' => 'KPI CASCADE']) as $k => $v) {
            $sSection->setCellValue($k, $v);
        }

        // 2. flat
        $sFlat = $buku->createSheet()->setTitle('Flat');
        foreach ([
            'C7' => 'DEFINISI', 'D7' => 'FORMULASI', 'G7' => 'BOBOT', 'I7' => 'PERIODE PENILAIAN', 'L7' => 'TARGET',
            'B10' => 'KPI 2026', 'B11' => 'KPI Pertama',
        ] as $k => $v) {
            $sFlat->setCellValue($k, $v);
        }

        // 3. section-flat
        $sSectionFlat = $buku->createSheet()->setTitle('SectionFlat');
        foreach ([
            'C7' => 'DEFINISI', 'D7' => 'FORMULASI', 'G7' => 'BOBOT', 'I7' => 'PERIODE PENILAIAN', 'L7' => 'TARGET',
            'B10' => 'KPI CASCADE',
        ] as $k => $v) {
            $sSectionFlat->setCellValue($k, $v);
        }

        // 4. matriks-vam
        $sVam = $buku->createSheet()->setTitle('MatriksVam');
        foreach ([
            'D7' => 'DEFINISI', 'E7' => 'FORMULASI', 'G7' => 'BOBOT', 'I7' => 'PERIODE PENILAIAN', 'L7' => 'TARGET',
            'B10' => 'KPI CASCADE',
        ] as $k => $v) {
            $sVam->setCellValue($k, $v);
        }

        // 5. tidak dikenal
        $sLain = $buku->createSheet()->setTitle('Lain');
        $sLain->setCellValue('A1', 'Daftar Hadir');

        $this->assertSame('section', $parser->deteksiFormat($sSection));
        $this->assertSame('flat', $parser->deteksiFormat($sFlat));
        $this->assertSame('section-flat', $parser->deteksiFormat($sSectionFlat));
        $this->assertSame('matriks-vam', $parser->deteksiFormat($sVam));
        $this->assertNull($parser->deteksiFormat($sLain));

        $buku->disconnectWorksheets();
    }
}
