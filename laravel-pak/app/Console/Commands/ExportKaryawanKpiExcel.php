<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Export sekali-jalan: rekap 1 baris per karyawan -- NIK, nama, jabatan, departemen, peran, status KPI, jumlah KPI. */
class ExportKaryawanKpiExcel extends Command
{
    protected $signature = 'export:karyawan-kpi {--output=storage/app/laporan-karyawan-kpi.xlsx} {--periode=}';

    protected $description = 'Export rekap NIK, nama, jabatan, departemen, peran, status KPI, dan jumlah KPI per karyawan ke Excel';

    public function handle(): int
    {
        $periode = (int) ($this->option('periode') ?: now()->year);

        $atasanNik = DB::table('atasan_karyawan')
            ->where('periode', $periode)
            ->pluck('atasan_nik')
            ->unique();

        $jumlahKpi = DB::table('kpi_individu')
            ->where('periode', $periode)
            ->selectRaw('karyawan_id, count(*) as jumlah')
            ->groupBy('karyawan_id')
            ->pluck('jumlah', 'karyawan_id');

        $rows = User::query()
            ->leftJoin('departemen', 'departemen.id', '=', 'users.departemen_id')
            ->leftJoin('jabatan', 'jabatan.id', '=', 'users.jabatan_id')
            ->orderBy('users.nama')
            ->get([
                'users.nik as nik',
                'users.nama as nama',
                'jabatan.nama as jabatan',
                'departemen.nama as departemen',
            ])
            ->map(function ($r) use ($atasanNik, $jumlahKpi) {
                $jumlah = $jumlahKpi[$r->nik] ?? 0;

                return [
                    $r->nik,
                    $r->nama,
                    $r->jabatan,
                    $r->departemen,
                    $atasanNik->contains($r->nik) ? 'Atasan' : 'User',
                    $jumlah > 0 ? 'Sudah masuk' : 'Belum masuk',
                    $jumlah,
                ];
            });

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['NIK', 'Nama', 'Jabatan', 'Departemen', 'Peran', 'Status KPI', "Jumlah KPI {$periode}"], null, 'A1');
        $sheet->fromArray($rows->all(), null, 'A2');

        $output = base_path($this->option('output'));
        (new Xlsx($spreadsheet))->save($output);

        $this->info("Tersimpan: {$output} ({$rows->count()} baris, periode {$periode})");

        return self::SUCCESS;
    }
}
