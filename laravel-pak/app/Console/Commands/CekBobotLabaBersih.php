<?php

namespace App\Console\Commands;

use App\Services\BobotLabaBersih;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CekBobotLabaBersih extends Command
{
    protected $signature = 'kpi:cek-bobot-laba {periode=2026}';

    protected $description = 'Daftar karyawan yang bobot KPI Laba Bersih-nya tidak sesuai aturan jabatan (hanya membaca, tidak mengubah data)';

    public function handle(): int
    {
        $baris = [];
        DB::table('kpi_individu as k')
            ->join('users as u', 'u.nik', '=', 'k.karyawan_id')
            ->where('k.periode', (int) $this->argument('periode'))
            ->where('k.nama', 'like', 'Laba Bersih%')
            ->orderBy('u.nama')
            ->get(['k.karyawan_id', 'u.nama', 'u.jabatan', 'k.bobot'])
            ->each(function ($k) use (&$baris) {
                $harus = BobotLabaBersih::untukJabatan($k->jabatan, $k->karyawan_id);
                if ($harus !== null && (float) $k->bobot !== (float) $harus) {
                    $baris[] = [$k->karyawan_id, $k->nama, $k->jabatan, (float) $k->bobot, $harus];
                }
            });

        $this->table(['NIK', 'Nama', 'Jabatan', 'Bobot sekarang', 'Seharusnya'], $baris);
        $this->info(count($baris).' karyawan tidak sesuai.');

        return self::SUCCESS;
    }
}
