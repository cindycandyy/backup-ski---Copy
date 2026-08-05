<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * User dummy untuk development/testing lokal (bukan data produksi).
 * Login user biasa: NIK 1234567890, password: password
 * Login admin: NIK 9000000001, password: password
 */
class DevUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['nik' => '1234567890'],
            [
                'nama' => 'Budi Tester',
                'jabatan' => 'PELAKSANA',
                'departemen' => 'SDM',
                'iddep' => 1,
                'akses' => 'user',
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );

        User::updateOrCreate(
            ['nik' => '9000000001'],
            [
                'nama' => 'Admin Tester',
                'jabatan' => 'MANAGER',
                'departemen' => 'SDM',
                'iddep' => 1,
                'akses' => 'admin',
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );
    }
}
