<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * User dummy untuk development/testing lokal (bukan data produksi).
 * NIK pegawai berformat TP1+angka (contoh: TP18366), bukan angka polos.
 * Login user biasa: NIK TP18366, password: password
 * Login admin: NIK TP19001, password: password
 * Login approver/SDM (Irisan 4b): NIK TP19002, password: password
 */
class DevUserSeeder extends Seeder
{
    public function run(): void
    {
        $jabatanPelaksana = Jabatan::where('departemen_id', 1)->where('kode', '1.3')->first();
        $jabatanManager = Jabatan::where('departemen_id', 1)->where('kode', '1.1')->first();
        $jabatanKabag = Jabatan::where('departemen_id', 1)->where('kode', '1.2')->first();

        User::updateOrCreate(
            ['nik' => 'TP18366'],
            [
                'nama' => 'Budi Tester',
                'jabatan' => 'PELAKSANA',
                'departemen' => 'SDM',
                'iddep' => 1,
                'departemen_id' => 1,
                'jabatan_id' => $jabatanPelaksana?->id,
                'akses' => 'user',
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );

        User::updateOrCreate(
            ['nik' => 'TP19001'],
            [
                'nama' => 'Admin Tester',
                'jabatan' => 'MANAGER',
                'departemen' => 'SDM',
                'iddep' => 1,
                'departemen_id' => 1,
                'jabatan_id' => $jabatanManager?->id,
                'akses' => 'admin',
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );

        User::updateOrCreate(
            ['nik' => 'TP19002'],
            [
                'nama' => 'Approver Tester',
                'jabatan' => 'KEPALA BAGIAN',
                'departemen' => 'SDM',
                'iddep' => 1,
                'departemen_id' => 1,
                'jabatan_id' => $jabatanKabag?->id,
                'akses' => 'user',
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );
    }
}
