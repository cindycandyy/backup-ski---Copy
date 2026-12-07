<?php

namespace App\Console\Commands;

use App\Models\KpiCapaianDokumen;
use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Reset capaian KPI 1 karyawan: target KPI (kpi_individu) TETAP ADA, tapi seluruh
 * capaian kuartalnya (kpi_capaian_kuartal, cascade ke kpi_capaian_dokumen &
 * kpi_riwayat_approval) dihapus -- jadi KPI kembali kosong/siap diisi dari 0%,
 * tanpa perlu input ulang definisi KPI-nya.
 */
class ResetCapaianKpiKaryawan extends Command
{
    protected $signature = 'kpi:reset-capaian-karyawan
        {nik : NIK karyawan yang capaian KPI-nya direset}
        {--periode= : Batasi reset ke periode tertentu saja (default: semua periode)}
        {--force : Lewati konfirmasi}';

    protected $description = 'Reset seluruh capaian KPI (kuartal) milik 1 karyawan ke kosong, tanpa menghapus KPI-nya';

    public function handle(): int
    {
        $nik = $this->argument('nik');
        $karyawan = User::where('nik', $nik)->first();

        if (! $karyawan) {
            $this->error("Karyawan dengan NIK {$nik} tidak ditemukan.");

            return self::FAILURE;
        }

        $query = KpiIndividu::where('karyawan_id', $nik);
        if ($periode = $this->option('periode')) {
            $query->where('periode', $periode);
        }
        $kpiIds = $query->pluck('id');

        if ($kpiIds->isEmpty()) {
            $this->warn("Tidak ada KPI untuk {$karyawan->nama} ({$nik}).");

            return self::SUCCESS;
        }

        $capaianQuery = KpiCapaianKuartal::withoutGlobalScope('terkirim')->whereIn('kpi_individu_id', $kpiIds);
        $jumlahCapaian = $capaianQuery->count();

        if ($jumlahCapaian === 0) {
            $this->warn("KPI {$karyawan->nama} ({$nik}) sudah kosong, tidak ada capaian yang direset.");

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm(
            "Reset {$jumlahCapaian} capaian kuartal milik {$karyawan->nama} ({$nik})? KPI tetap ada, persentase capaian kembali ke 0/kosong."
        )) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($capaianQuery) {
            $fileList = KpiCapaianDokumen::whereIn('kpi_capaian_kuartal_id', $capaianQuery->clone()->pluck('id'))
                ->pluck('nama_file')
                ->merge($capaianQuery->clone()->whereNotNull('dokumen_pendukung')->pluck('dokumen_pendukung'))
                ->filter()
                ->unique();

            foreach ($fileList as $namaFile) {
                Storage::disk('public')->delete('fileKpiIndividu/'.$namaFile);
            }

            $capaianQuery->clone()->delete();
        });

        $this->info("Selesai: {$jumlahCapaian} capaian kuartal milik {$karyawan->nama} ({$nik}) direset ke kosong.");

        return self::SUCCESS;
    }
}
