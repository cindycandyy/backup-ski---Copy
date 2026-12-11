<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\KpiPunishmentRewardController;
use App\Models\KpiIndividu;
use App\Models\KpiPunishmentReward;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Tests\TestCase;

class ImportKpiWajibTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $periode = 2026;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'nik' => 'ADM001',
            'nama' => 'Admin SDM',
            'departemen' => 'SDM',
            'akses' => 'admin',
        ]);
    }

    private function buatKaryawanDenganKpi(
        string $nik,
        string $nama,
        string $departemen = 'Produksi',
        ?int $periode = null,
        bool $aktif = true
    ): User {
        $karyawan = User::factory()->create([
            'nik' => $nik,
            'nama' => $nama,
            'departemen' => $departemen,
            'akses' => 'user',
        ]);

        $factory = KpiIndividu::factory();
        $factory = $aktif ? $factory->aktif() : $factory->menungguAtasan();
        $factory->create([
            'karyawan_id' => $karyawan->nik,
            'periode' => $periode ?? $this->periode,
        ]);

        return $karyawan;
    }

    /** Poin baris 4 diseragamkan ke 2 supaya hitungan di tes lama tetap sederhana; bawaan template dites terpisah. */
    private function unduhWorkbookTemplate(int $periode, bool $poinSeragam = true): Spreadsheet
    {
        $response = $this->actingAs($this->admin)
            ->get(route('master-data.punishment-reward.template', ['periode' => $periode]));

        $response->assertOk();
        $response->assertDownload("template-kpi-wajib-{$periode}.xlsx");

        $tmpPath = tempnam(sys_get_temp_dir(), 'tpl_kpi_wajib_');
        file_put_contents($tmpPath, $response->streamedContent());

        try {
            $wb = (new XlsxReader())->load($tmpPath);
            if ($poinSeragam) {
                for ($i = 0; $i < 7; $i++) {
                    $wb->getSheetByName('Penilaian')->setCellValue(chr(ord('D') + $i).'4', 2);
                }
            }

            return $wb;
        } finally {
            @unlink($tmpPath);
        }
    }

    private function buatFileUpload(Spreadsheet $spreadsheet, string $namaFile = 'kpi-wajib.xlsx'): UploadedFile
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'upl_kpi_wajib_');
        try {
            (new XlsxWriter($spreadsheet))->save($tmpPath);
            $spreadsheet->disconnectWorksheets();
            $konten = (string) file_get_contents($tmpPath);
        } finally {
            @unlink($tmpPath);
        }

        return UploadedFile::fake()->createWithContent($namaFile, $konten);
    }

    public function test_template_mengunduh_xlsx_dan_memuat_daftar_karyawan(): void
    {
        $this->buatKaryawanDenganKpi('00201', 'Budi Santoso', 'Produksi');
        $this->buatKaryawanDenganKpi('00105', 'Andi Wijaya', 'SDM');
        // Karyawan belum aktif KPI atau beda periode tidak boleh ikut masuk template.
        $this->buatKaryawanDenganKpi('00999', 'Zaki Belum Aktif', 'SDM', $this->periode, false);
        $this->buatKaryawanDenganKpi('00888', 'Yuni Periode Lain', 'SDM', 2025, true);

        $workbook = $this->unduhWorkbookTemplate($this->periode, false);

        $this->assertSame('Penilaian', $workbook->getActiveSheet()->getTitle());
        $this->assertNotNull($workbook->getSheetByName('Petunjuk'));

        $sheet = $workbook->getSheetByName('Penilaian');
        $this->assertSame('Penilaian KPI Wajib', $sheet->getCell('A1')->getValue());
        $this->assertSame($this->periode, (int) $sheet->getCell('B1')->getValue());
        $this->assertSame('D5', $sheet->getFreezePane());

        $this->assertSame('NIK', $sheet->getCell('A2')->getValue());
        $this->assertSame('Nama', $sheet->getCell('B2')->getValue());
        $this->assertSame('Departemen', $sheet->getCell('C2')->getValue());
        $this->assertSame('Jenis', $sheet->getCell('A3')->getValue());
        $this->assertSame('Poin (%)', $sheet->getCell('A4')->getValue());

        $indikator = array_keys(KpiPunishmentRewardController::INDIKATOR_WAJIB);
        foreach ($indikator as $i => $namaIndikator) {
            $kolom = chr(ord('D') + $i);
            $this->assertSame($namaIndikator, $sheet->getCell("{$kolom}2")->getValue());
            $this->assertSame(KpiPunishmentRewardController::POIN_STANDAR[$namaIndikator], (int) $sheet->getCell("{$kolom}4")->getValue());
        }
        $this->assertSame('Punishment', $sheet->getCell('D3')->getValue());
        $this->assertSame('Reward', $sheet->getCell('G3')->getValue());
        $this->assertSame('Reward/Punishment', $sheet->getCell('I3')->getValue());

        // Urut berdasarkan nama: Andi Wijaya (baris 5), Budi Santoso (baris 6), NIK bertipe string.
        $this->assertSame('00105', $sheet->getCell('A5')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A5')->getDataType());
        $this->assertSame('Andi Wijaya', $sheet->getCell('B5')->getValue());
        $this->assertSame('SDM', $sheet->getCell('C5')->getValue());

        $this->assertSame('00201', $sheet->getCell('A6')->getValue());
        $this->assertSame('Budi Santoso', $sheet->getCell('B6')->getValue());
        $this->assertSame('Produksi', $sheet->getCell('C6')->getValue());
        $this->assertNull($sheet->getCell('A7')->getValue());

        $this->assertTrue($sheet->getCell('D5')->hasDataValidation());
        $validasi = $sheet->getCell('D5')->getDataValidation();
        $this->assertTrue($validasi->getAllowBlank());
        $this->assertSame('"Ya,Tidak"', $validasi->getFormula1());

        $workbook->disconnectWorksheets();
    }

    public function test_pratinjau_menghitung_reward_punishment_normal_dan_tidak_menulis_db(): void
    {
        $this->buatKaryawanDenganKpi('K001', 'Andi', 'SDM');
        $this->buatKaryawanDenganKpi('K002', 'Budi', 'Produksi');
        $this->buatKaryawanDenganKpi('K003', 'Citra', 'Penjualan');
        $this->buatKaryawanDenganKpi('K004', 'Dedi', 'Keuangan');

        KpiPunishmentReward::create([
            'karyawan_id' => 'K003',
            'periode' => $this->periode,
            'tipe' => 'reward',
            'persen' => 5,
            'alasan' => 'Data lama Citra',
            'diberikan_oleh' => $this->admin->nik,
        ]);

        $workbook = $this->unduhWorkbookTemplate($this->periode);
        $sheet = $workbook->getSheetByName('Penilaian');

        // Baris 5 (Andi): Learning Ya (+2), Innovation Ya (+2), Compliance Tidak (-2) => Reward 2%
        $sheet->setCellValue('B5', 'Nama Diubah Di Excel');
        $sheet->setCellValue('F5', 'Tidak');
        $sheet->setCellValue('G5', 'Ya');
        $sheet->setCellValue('H5', 'Ya');

        // Baris 6 (Budi): Zero Accident " tidak " (-2), Risk Management "TIDAK" (-2) => Punishment 4%
        $sheet->setCellValue('E6', ' tidak ');
        $sheet->setCellValue('J6', 'TIDAK');

        // Baris 7 (Citra): Zero Accident Ya (0) => Normal (punya record sendiri -> keterangan dihapus)
        $sheet->setCellValue('E7', 'Ya');

        // Baris 8 (Dedi): semua kosong => dilewati

        $response = $this->actingAs($this->admin)->post(route('master-data.punishment-reward.import'), [
            'file' => $this->buatFileUpload($workbook),
            'periode' => (string) $this->periode,
            'terapkan' => '0',
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJson([
                'pesan' => 'berhasil',
                'ringkasan' => [
                    'reward' => 1,
                    'punishment' => 1,
                    'normal' => 1,
                    'dilewati' => 1,
                ],
                'errors' => [],
            ]);

        $data = collect($response->json('data'))->keyBy('nik');
        $this->assertCount(3, $data);

        $this->assertSame('Andi', $data['K001']['nama']);
        $this->assertSame('SDM', $data['K001']['departemen']);
        $this->assertSame('reward', $data['K001']['tipe']);
        $this->assertSame(2, $data['K001']['persen']);
        $this->assertSame(
            'Compliance Commitment -2, Learning Effectiveness +2, Corporate Innovation Contribution +2',
            $data['K001']['rincian']
        );

        $this->assertSame('punishment', $data['K002']['tipe']);
        $this->assertSame(4, $data['K002']['persen']);

        $this->assertSame('normal', $data['K003']['tipe']);
        $this->assertSame(0, $data['K003']['persen']);
        $this->assertSame('- (data lama akan dihapus)', $data['K003']['rincian']);

        // Pratinjau tidak boleh menulis atau menghapus apa pun di database.
        $this->assertDatabaseMissing('kpi_punishment_reward', ['karyawan_id' => 'K001', 'periode' => $this->periode]);
        $this->assertDatabaseMissing('kpi_punishment_reward', ['karyawan_id' => 'K002', 'periode' => $this->periode]);
        $this->assertDatabaseHas('kpi_punishment_reward', ['karyawan_id' => 'K003', 'periode' => $this->periode, 'persen' => 5]);
    }

    public function test_terapkan_menyimpan_nilai_bersih_alasan_dan_menghapus_record_normal(): void
    {
        $this->buatKaryawanDenganKpi('K001', 'Andi', 'SDM');
        $this->buatKaryawanDenganKpi('K002', 'Budi', 'Produksi');
        $this->buatKaryawanDenganKpi('K003', 'Citra', 'Penjualan');

        // Record global (karyawan_id NULL) tidak boleh pernah terhapus oleh hasil Normal karyawan.
        KpiPunishmentReward::create([
            'karyawan_id' => null,
            'periode' => $this->periode,
            'tipe' => 'reward',
            'persen' => 3,
            'alasan' => 'Bonus semua karyawan',
            'diberikan_oleh' => $this->admin->nik,
        ]);

        KpiPunishmentReward::create([
            'karyawan_id' => 'K003',
            'periode' => $this->periode,
            'tipe' => 'punishment',
            'persen' => 6,
            'alasan' => 'Punishment lama Citra',
            'diberikan_oleh' => $this->admin->nik,
        ]);

        $workbook = $this->unduhWorkbookTemplate($this->periode);
        $sheet = $workbook->getSheetByName('Penilaian');

        // Andi: Learning Ya (+2), Innovation Ya (+2), Compliance Tidak (-2) => Reward 2%
        $sheet->setCellValue('F5', 'Tidak');
        $sheet->setCellValue('G5', 'Ya');
        $sheet->setCellValue('H5', 'Ya');

        // Budi: Zero Accident Tidak (-2) => Punishment 2%
        $sheet->setCellValue('E6', 'Tidak');

        // Citra: Learning Ya (+2), Zero Indisipliner Tidak (-2) => Normal (record sendiri dihapus)
        $sheet->setCellValue('D7', 'Tidak');
        $sheet->setCellValue('G7', 'Ya');

        $this->actingAs($this->admin)->post(route('master-data.punishment-reward.import'), [
            'file' => $this->buatFileUpload($workbook),
            'periode' => (string) $this->periode,
            'terapkan' => '1',
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertDatabaseHas('kpi_punishment_reward', [
            'karyawan_id' => 'K001',
            'periode' => $this->periode,
            'tipe' => 'reward',
            'persen' => 2,
            'alasan' => 'KPI Wajib: Compliance Commitment -2, Learning Effectiveness +2, Corporate Innovation Contribution +2',
            'diberikan_oleh' => $this->admin->nik,
        ]);

        $this->assertDatabaseHas('kpi_punishment_reward', [
            'karyawan_id' => 'K002',
            'periode' => $this->periode,
            'tipe' => 'punishment',
            'persen' => 2,
            'alasan' => 'KPI Wajib: Zero Accident -2',
            'diberikan_oleh' => $this->admin->nik,
        ]);

        $this->assertDatabaseMissing('kpi_punishment_reward', [
            'karyawan_id' => 'K003',
            'periode' => $this->periode,
        ]);

        $this->assertDatabaseHas('kpi_punishment_reward', [
            'karyawan_id' => null,
            'periode' => $this->periode,
            'persen' => 3,
        ]);

        $this->assertDatabaseMissing('kpi_punishment_reward', ['persen' => 0]);
    }

    public function test_nilai_bersih_dibatasi_maksimal_sepuluh(): void
    {
        $this->buatKaryawanDenganKpi('K001', 'Andi', 'SDM');
        $this->buatKaryawanDenganKpi('K002', 'Budi', 'Produksi');

        $workbook = $this->unduhWorkbookTemplate($this->periode);
        $sheet = $workbook->getSheetByName('Penilaian');

        for ($i = 0; $i < 7; $i++) {
            $kolom = chr(ord('D') + $i);
            $sheet->setCellValue("{$kolom}4", 5);
        }

        // Andi: +5 +5 +5 = +15 -> clamp ke +10
        $sheet->setCellValue('G5', 'Ya');
        $sheet->setCellValue('H5', 'Ya');
        $sheet->setCellValue('I5', 'Ya');

        // Budi: -5 -5 -5 = -15 -> clamp ke -10 (punishment 10)
        $sheet->setCellValue('D6', 'Tidak');
        $sheet->setCellValue('E6', 'Tidak');
        $sheet->setCellValue('F6', 'Tidak');

        $this->actingAs($this->admin)->post(route('master-data.punishment-reward.import'), [
            'file' => $this->buatFileUpload($workbook),
            'periode' => (string) $this->periode,
            'terapkan' => '1',
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertDatabaseHas('kpi_punishment_reward', [
            'karyawan_id' => 'K001',
            'periode' => $this->periode,
            'tipe' => 'reward',
            'persen' => 10,
        ]);

        $this->assertDatabaseHas('kpi_punishment_reward', [
            'karyawan_id' => 'K002',
            'periode' => $this->periode,
            'tipe' => 'punishment',
            'persen' => 10,
        ]);
    }

    public function test_isi_sel_tidak_valid_mengembalikan_422_saat_terapkan_dan_tidak_menulis_db(): void
    {
        $this->buatKaryawanDenganKpi('K001', 'Andi', 'SDM');
        $this->buatKaryawanDenganKpi('K002', 'Budi', 'Produksi');

        $workbook = $this->unduhWorkbookTemplate($this->periode);
        $sheet = $workbook->getSheetByName('Penilaian');
        $sheet->setCellValue('G5', 'Ya');
        $sheet->setCellValue('D6', 'Kadang');

        $file = $this->buatFileUpload($workbook);

        $response = $this->actingAs($this->admin)->post(route('master-data.punishment-reward.import'), [
            'file' => $file,
            'periode' => (string) $this->periode,
            'terapkan' => '1',
        ], ['Accept' => 'application/json']);

        $response->assertStatus(422);
        $this->assertNotEmpty($response->json('errors'));
        $this->assertStringContainsString('6', $response->json('errors.0'));
        $this->assertSame(0, KpiPunishmentReward::count());
    }

    public function test_periode_tidak_cocok_dan_sheet_salah_ditolak_422(): void
    {
        $this->buatKaryawanDenganKpi('K001', 'Andi', 'SDM');

        $workbook = $this->unduhWorkbookTemplate($this->periode);
        $filePeriode2026 = $this->buatFileUpload($workbook);

        // File B1 = 2026 diunggah untuk periode 2025 -> ditolak 422.
        $this->actingAs($this->admin)->post(route('master-data.punishment-reward.import'), [
            'file' => $filePeriode2026,
            'periode' => '2025',
            'terapkan' => '0',
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Tanpa sheet bernama "Penilaian" (tidak boleh fallback ke sheet pertama) -> ditolak 422.
        $workbookSalahSheet = $this->unduhWorkbookTemplate($this->periode);
        $workbookSalahSheet->getSheetByName('Penilaian')->setTitle('Data');

        $this->actingAs($this->admin)->post(route('master-data.punishment-reward.import'), [
            'file' => $this->buatFileUpload($workbookSalahSheet),
            'periode' => (string) $this->periode,
            'terapkan' => '0',
        ], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_baris_kosong_tidak_menyentuh_data_lama_karyawan(): void
    {
        $this->buatKaryawanDenganKpi('K001', 'Andi', 'SDM');
        $this->buatKaryawanDenganKpi('K002', 'Budi', 'Produksi');

        KpiPunishmentReward::create([
            'karyawan_id' => 'K001',
            'periode' => $this->periode,
            'tipe' => 'punishment',
            'persen' => 8,
            'alasan' => 'Catatan manual sebelumnya',
            'diberikan_oleh' => $this->admin->nik,
        ]);

        $workbook = $this->unduhWorkbookTemplate($this->periode);
        $sheet = $workbook->getSheetByName('Penilaian');
        // Baris 5 (Andi) dibiarkan seluruh 7 selnya kosong; baris 6 (Budi) diisi Reward +2.
        $sheet->setCellValue('G6', 'Ya');

        $this->actingAs($this->admin)->post(route('master-data.punishment-reward.import'), [
            'file' => $this->buatFileUpload($workbook),
            'periode' => (string) $this->periode,
            'terapkan' => '1',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('ringkasan.dilewati', 1)
            ->assertJsonPath('ringkasan.reward', 1);

        $this->assertDatabaseHas('kpi_punishment_reward', [
            'karyawan_id' => 'K001',
            'periode' => $this->periode,
            'tipe' => 'punishment',
            'persen' => 8,
            'alasan' => 'Catatan manual sebelumnya',
        ]);

        $this->assertDatabaseHas('kpi_punishment_reward', [
            'karyawan_id' => 'K002',
            'periode' => $this->periode,
            'tipe' => 'reward',
            'persen' => 2,
        ]);
    }

    public function test_nik_asing_duplikat_poin_salah_header_diubah_dan_sel_formula(): void
    {
        $this->buatKaryawanDenganKpi('K001', 'Andi', 'SDM');

        // Header baris 2 diubah -> ditolak 422.
        $wbHeader = $this->unduhWorkbookTemplate($this->periode);
        $wbHeader->getSheetByName('Penilaian')->setCellValue('D2', 'Judul Salah');
        $this->actingAs($this->admin)->post(route('master-data.punishment-reward.import'), [
            'file' => $this->buatFileUpload($wbHeader),
            'periode' => (string) $this->periode,
            'terapkan' => '0',
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Baris 4 poin di luar 0..10 -> ditolak 422.
        $wbPoin = $this->unduhWorkbookTemplate($this->periode);
        $wbPoin->getSheetByName('Penilaian')->setCellValue('D4', 12);
        $this->actingAs($this->admin)->post(route('master-data.punishment-reward.import'), [
            'file' => $this->buatFileUpload($wbPoin),
            'periode' => (string) $this->periode,
            'terapkan' => '0',
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // NIK duplikat dan NIK tidak dikenal tercatat di errors beserta nomor baris Excel.
        $wbBarisError = $this->unduhWorkbookTemplate($this->periode);
        $sheetErr = $wbBarisError->getSheetByName('Penilaian');
        $sheetErr->setCellValue('G5', 'Ya');
        $sheetErr->setCellValueExplicit('A6', 'K001', DataType::TYPE_STRING);
        $sheetErr->setCellValue('G6', 'Ya');
        $sheetErr->setCellValueExplicit('A7', 'K999', DataType::TYPE_STRING);
        $sheetErr->setCellValue('G7', 'Ya');

        $resErr = $this->actingAs($this->admin)->post(route('master-data.punishment-reward.import'), [
            'file' => $this->buatFileUpload($wbBarisError),
            'periode' => (string) $this->periode,
            'terapkan' => '0',
        ], ['Accept' => 'application/json'])->assertOk();

        $daftarError = $resErr->json('errors');
        $this->assertCount(2, $daftarError);
        $this->assertStringContainsString('6', $daftarError[0]);
        $this->assertStringContainsString('7', $daftarError[1]);

        // Sel formula membaca getOldCalculatedValue() (nilai cache 'Ya'), bukan mengeksekusi formula ('Tidak').
        $wbFormula = $this->unduhWorkbookTemplate($this->periode);
        $sheetFormula = $wbFormula->getSheetByName('Penilaian');
        $sheetFormula->getCell('G5')
            ->setValueExplicit('=IF(1=1,"Tidak","Ya")', DataType::TYPE_FORMULA)
            ->setCalculatedValue('Ya');

        $tmpFormula = tempnam(sys_get_temp_dir(), 'fml_kpi_wajib_');
        try {
            $writer = new XlsxWriter($wbFormula);
            $writer->setPreCalculateFormulas(false);
            $writer->save($tmpFormula);
            $wbFormula->disconnectWorksheets();

            // Writer PhpSpreadsheet menulis cache "0"; tiru Excel asli yang menyimpan hasil rumusnya.
            $zip = new \ZipArchive;
            $zip->open($tmpFormula);
            $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->addFromString('xl/worksheets/sheet1.xml', str_replace('</f><v>0</v>', '</f><v>Ya</v>', $xml));
            $zip->close();

            $fileFormula = UploadedFile::fake()->createWithContent('formula.xlsx', (string) file_get_contents($tmpFormula));
        } finally {
            @unlink($tmpFormula);
        }

        $this->actingAs($this->admin)->post(route('master-data.punishment-reward.import'), [
            'file' => $fileFormula,
            'periode' => (string) $this->periode,
            'terapkan' => '0',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('ringkasan.reward', 1)
            ->assertJsonPath('data.0.persen', 2);
    }

    public function test_non_admin_mendapat_403(): void
    {
        $karyawanBiasa = User::factory()->create(['akses' => 'user']);
        $atasan = User::factory()->create(['akses' => 'atasan']);

        foreach ([$karyawanBiasa, $atasan] as $pengguna) {
            $this->actingAs($pengguna)
                ->get(route('master-data.punishment-reward.template', ['periode' => $this->periode]))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->postJson(route('master-data.punishment-reward.import'), [
                    'periode' => (string) $this->periode,
                ])
                ->assertForbidden();
        }
    }
}
