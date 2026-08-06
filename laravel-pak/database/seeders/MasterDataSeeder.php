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

        Setting::set('periode_aktif', (string) now()->year);
        Setting::set('kuartal_aktif', 'Q1');
    }
}
