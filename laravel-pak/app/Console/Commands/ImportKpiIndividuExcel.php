<?php

namespace App\Console\Commands;

use App\Models\KpiIndividu;
use App\Models\User;
use App\Services\BobotLabaBersih;
use App\Services\KpiExcelParser;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Import KPI Individu dari formulir Excel resmi HR (1 sheet = 1 karyawan).
 * Seluruh logika baca/parse Excel berada di App\Services\KpiExcelParser.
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

    public function handle(KpiExcelParser $parser): int
    {
        $path = $this->argument('file');

        if (! is_readable($path)) {
            $this->error("File tidak ditemukan atau tidak bisa dibaca: {$path}");

            return self::FAILURE;
        }

        $format = $this->option('format');

        if (! in_array($format, KpiExcelParser::FORMAT_DIDUKUNG, true)) {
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

        $spreadsheet = $parser->muatSpreadsheet($path);
        $hasil = collect();

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            if (in_array($sheet->getTitle(), $sheetDilewati, true)) {
                continue;
            }

            $hasil->push($parser->parseSheet(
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
     * @param  Collection<int, array<string, mixed>>  $hasil
     */
    private function tampilkanRingkasan(Collection $hasil): void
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

            $jabatan = User::where('nik', $sheetHasil['nik'])->value('jabatan');
            foreach ($sheetHasil['baris'] as $b) {
                if ($pesanLaba = BobotLabaBersih::pesanKetidaksesuaian($b['nama'] ?? null, (float) $b['bobot'], $jabatan, $sheetHasil['nik'])) {
                    $sheetHasil['warning'][] = $pesanLaba;
                }
            }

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
