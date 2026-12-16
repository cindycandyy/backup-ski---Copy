<?php

namespace Tests\Feature;

use App\Models\KpiIndividu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportKpiExcelTest extends TestCase
{
    use RefreshDatabase;

    public function test_bobot_rumus_dan_sub_kpi_terbaca(): void
    {
        User::factory()->create(['nik' => 'TP00001']);

        $buku = new Spreadsheet;
        $sel = [
            'B1' => 'KPI 2026', 'C4' => ': Contoh', 'D4' => 'TP00001', 'B10' => 'KPI CASCADE',
            'A11' => '1', 'B11' => 'Nilai Penjualan:', 'J11' => 'Bulanan', 'M11' => '>100%',
            'B12' => 'a Insektisida', 'H12' => '=0.5*0.4', 'J12' => 'Bulanan', 'M12' => '=40+10',
            'A13' => '2', 'B13' => 'a. Porsi', 'H13' => 0.3, 'J13' => 'Bulanan', 'M13' => 5,
        ];
        foreach ($sel as $alamat => $nilai) {
            $buku->getActiveSheet()->setCellValue($alamat, $nilai);
        }
        $file = tempnam(sys_get_temp_dir(), 'kpi').'.xlsx';
        (new Xlsx($buku))->save($file);

        $this->artisan('kpi:import-excel', ['file' => $file])
            ->expectsConfirmation('Lanjutkan import ke database?', 'yes')
            ->assertSuccessful();
        unlink($file);

        $kpi = KpiIndividu::orderBy('id')->get();
        $this->assertSame(['Nilai Penjualan:', 'a. Insektisida', 'a. Porsi'], $kpi->pluck('nama')->all());
        $this->assertSame([null, 'Nilai Penjualan', null], $kpi->pluck('induk')->all());
        $this->assertEquals(20, $kpi[1]->bobot);
        $this->assertSame('50', $kpi[1]->target);
    }

    public function test_baris_yang_disembunyikan_di_excel_tidak_diimpor(): void
    {
        User::factory()->create(['nik' => 'TP00002']);

        $buku = new Spreadsheet;
        $sheet = $buku->getActiveSheet();
        foreach ([
            'B1' => 'KPI 2026', 'C4' => ': Contoh', 'D4' => 'TP00002', 'B10' => 'KPI CASCADE',
            'A11' => '1', 'B11' => 'KPI terlihat', 'H11' => 1, 'J11' => 'Bulanan',
            'A12' => '2', 'B12' => 'KPI disembunyikan', 'H12' => 0.5, 'J12' => 'Bulanan',
        ] as $alamat => $nilai) {
            $sheet->setCellValue($alamat, $nilai);
        }
        $sheet->getRowDimension(12)->setVisible(false);
        $file = tempnam(sys_get_temp_dir(), 'kpi').'.xlsx';
        (new Xlsx($buku))->save($file);

        $this->artisan('kpi:import-excel', ['file' => $file])
            ->expectsConfirmation('Lanjutkan import ke database?', 'yes')
            ->assertSuccessful();
        unlink($file);

        $this->assertSame(['KPI terlihat'], KpiIndividu::pluck('nama')->all());
    }
}
