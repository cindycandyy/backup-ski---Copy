<?php

namespace Database\Seeders;

use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Seed awal Master Data (Departemen/Jabatan/Setting), dijalankan SEBELUM DevUserSeeder
 * supaya departemen id=1 ("SDM") cocok dgn users.iddep=1 yang sudah dipakai di seeder lain.
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $sdm = Departemen::updateOrCreate(['id' => 1], ['nama' => 'SDM']);

        Jabatan::updateOrCreate(
            ['departemen_id' => $sdm->id, 'kode' => '1.1'],
            ['nama' => 'MANAGER', 'urutan' => 1]
        );
        Jabatan::updateOrCreate(
            ['departemen_id' => $sdm->id, 'kode' => '1.2'],
            ['nama' => 'KEPALA BAGIAN', 'urutan' => 2]
        );
        Jabatan::updateOrCreate(
            ['departemen_id' => $sdm->id, 'kode' => '1.3'],
            ['nama' => 'PELAKSANA', 'urutan' => 3]
        );

        // Departemen tambahan -- dipakai user dummy [dummy] di DevUserSeeder supaya
        // filter Departemen di Laporan KPI Individu punya lebih dari 1 pilihan saat testing.
        $penjualan = Departemen::updateOrCreate(['id' => 2], ['nama' => 'Penjualan']);
        Jabatan::updateOrCreate(
            ['departemen_id' => $penjualan->id, 'kode' => '2.1'],
            ['nama' => 'STAF PENJUALAN', 'urutan' => 3]
        );

        $produksi = Departemen::updateOrCreate(['id' => 3], ['nama' => 'Produksi']);
        Jabatan::updateOrCreate(
            ['departemen_id' => $produksi->id, 'kode' => '3.1'],
            ['nama' => 'STAF PRODUKSI', 'urutan' => 3]
        );

        Setting::set('periode_aktif', (string) now()->year);
        Setting::set('kuartal_aktif', 'Q1');
    }
}
