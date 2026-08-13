<?php

namespace Database\Seeders;

use App\Models\AtasanKaryawan;
use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun admin & Atasan Level 2 SPI -- placeholder sampai data asli lengkap diberikan.
 * Login admin: NIK ADMIN01, password: password
 * Login atasan level 2 (approve tahap ke-2 tim SPI, di atas Erfan): NIK ATASAN2-SPI, password: password
 *
 * Dijalankan SETELAH SpiRealDataSeeder supaya Departemen "Satuan Pengawas Internal"
 * sudah ada untuk ATASAN2-SPI.
 */
class DevUserSeeder extends Seeder
{
    public function run(): void
    {
        $sdm = Departemen::firstOrCreate(['nama' => 'SDM']);
        $jabatanManager = Jabatan::where('departemen_id', $sdm->id)->where('kode', '1.1')->first();

        User::updateOrCreate(
            ['nik' => 'ADMIN01'],
            [
                'nama' => 'Admin (belum diisi)',
                'jabatan' => 'MANAGER',
                'departemen' => $sdm->nama,
                'iddep' => $sdm->id,
                'departemen_id' => $sdm->id,
                'jabatan_id' => $jabatanManager?->id,
                'akses' => 'admin',
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );

        $spi = Departemen::where('nama', 'Satuan Pengawas Internal')->first();

        $atasan2 = User::updateOrCreate(
            ['nik' => 'ATASAN2-SPI'],
            [
                'nama' => 'Atasan Level 2 SPI (belum diisi)',
                'jabatan' => 'DIREKTUR',
                'departemen' => $spi?->nama,
                'iddep' => $spi?->id,
                'departemen_id' => $spi?->id,
                'jabatan_id' => null,
                'akses' => 'atasan',
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );

        AtasanKaryawan::updateOrCreate(
            ['karyawan_nik' => 'T2115300', 'periode' => now()->year],
            ['atasan_nik' => $atasan2->nik]
        );
    }
}
