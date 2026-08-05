<?php

namespace Database\Seeders;

use App\Models\BoundaryIndicator;
use Illuminate\Database\Seeder;

/**
 * Port dari sql/seed_boundary_indicator.sql (aplikasi PHP native lama).
 * 3 baris pertama pakai nama persis dari spesifikasi asli; 6 sisanya placeholder
 * -- WAJIB dikonfirmasi/diganti oleh product owner sebelum dijalankan di produksi.
 */
class BoundaryIndicatorSeeder extends Seeder
{
    public function run(): void
    {
        $indicators = [
            ['nama' => 'TJSL Program Contribution', 'reward_punishment' => 'Reward', 'keterangan' => 'Kontribusi terhadap program Tanggung Jawab Sosial & Lingkungan', 'urutan' => 1],
            ['nama' => 'Zero Fraud Tolerance', 'reward_punishment' => 'Punishment', 'keterangan' => 'Bebas dari tindakan fraud/kecurangan', 'urutan' => 2],
            ['nama' => 'Number of Accident', 'reward_punishment' => 'Punishment', 'keterangan' => 'Jumlah kecelakaan kerja yang terjadi', 'urutan' => 3],
            // 6 baris berikut DUMMY/placeholder wajar (bukan spek asli) -- WAJIB dikonfirmasi ke product owner sebelum deploy produksi.
            ['nama' => 'Kepatuhan terhadap SOP', 'reward_punishment' => 'Punishment', 'keterangan' => '[DUMMY] Kepatuhan terhadap prosedur operasional standar', 'urutan' => 4],
            ['nama' => 'Ketepatan Waktu Pelaporan', 'reward_punishment' => 'Punishment', 'keterangan' => '[DUMMY] Ketepatan waktu submit laporan berkala', 'urutan' => 5],
            ['nama' => 'Keselamatan Kerja (K3)', 'reward_punishment' => 'Reward & Punishment', 'keterangan' => '[DUMMY] Kepatuhan terhadap standar keselamatan kerja', 'urutan' => 6],
            ['nama' => 'Inovasi / Improvement', 'reward_punishment' => 'Reward', 'keterangan' => '[DUMMY] Kontribusi ide perbaikan proses kerja', 'urutan' => 7],
            ['nama' => 'Pengembangan Diri', 'reward_punishment' => 'Reward', 'keterangan' => '[DUMMY] Partisipasi pelatihan / sertifikasi', 'urutan' => 8],
            ['nama' => 'Kolaborasi Lintas Unit', 'reward_punishment' => 'Reward & Punishment', 'keterangan' => '[DUMMY] Kontribusi kerja sama lintas fungsi/departemen', 'urutan' => 9],
        ];

        foreach ($indicators as $indicator) {
            BoundaryIndicator::updateOrCreate(['nama' => $indicator['nama']], $indicator);
        }
    }
}
