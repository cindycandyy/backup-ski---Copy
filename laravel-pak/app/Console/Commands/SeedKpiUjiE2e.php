<?php

namespace App\Console\Commands;

use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use Illuminate\Console\Command;

// Precondition data untuk tests/e2e (Playwright + Cucumber) -- BUKAN untuk dipakai di
// produksi/dev seeding biasa. Dipanggil dari step "Diberikan terdapat KPI/capaian ...
// berstatus ..." lewat `php artisan test:seed-kpi-e2e`, supaya tiap skenario approval
// independen tanpa harus menjalankan ulang skenario "karyawan ajukan KPI" dulu.
class SeedKpiUjiE2e extends Command
{
    protected $signature = 'test:seed-kpi-e2e
        {jenis : kpi atau capaian}
        {nik : NIK karyawan pemilik}
        {status : status_approval (jenis=kpi) atau status_penilaian (jenis=capaian)}
        {--periode=}';

    protected $description = 'Seed data KPI/capaian untuk precondition test E2E (dipakai tests/e2e saja)';

    public function handle(): int
    {
        $periode = (int) ($this->option('periode') ?: now()->year);
        $nik = $this->argument('nik');
        $status = $this->argument('status');

        // Bersihkan sisa seed sebelumnya milik NIK ini dulu -- tanpa ini, kartu "KPI Uji E2E"
        // menumpuk antar run/skenario dan bikin selector `.first()` di step Playwright
        // (mis. cari kartu "aktif" buat upload capaian) kena kartu bekas run lama, bukan yang
        // baru dibuat skenario yang sedang jalan.
        $kpiLamaIds = KpiIndividu::where('karyawan_id', $nik)->where('nama', 'like', 'KPI Uji E2E%')->pluck('id');
        KpiCapaianKuartal::whereIn('kpi_individu_id', $kpiLamaIds)->delete();
        KpiIndividu::whereIn('id', $kpiLamaIds)->delete();

        $kpi = KpiIndividu::create([
            'karyawan_id' => $nik,
            'nama' => 'KPI Uji E2E '.$status.' '.now()->timestamp,
            'tipe_kpi' => 'Teknis Individu',
            'bobot' => 25,
            'frekuensi' => 'Quarterly',
            'tipe_validitas' => 'DOKUMEN',
            'status' => 'aktif',
            'status_approval' => $this->argument('jenis') === 'kpi' ? $status : 'aktif',
            'periode' => $periode,
        ]);

        if ($this->argument('jenis') === 'capaian') {
            $capaian = KpiCapaianKuartal::create([
                'kpi_individu_id' => $kpi->id,
                'kuartal' => 'Q1',
                'tahun' => $periode,
                'persentase_capaian' => 85,
                'klaim_skor' => 4,
                'diupload_oleh' => $nik,
                'tanggal_upload' => now(),
                'status_penilaian' => $status,
            ]);

            $this->line((string) $capaian->id);

            return self::SUCCESS;
        }

        $this->line((string) $kpi->id);

        return self::SUCCESS;
    }
}
