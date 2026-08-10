<?php

namespace Database\Seeders;

use App\Models\AtasanKaryawan;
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
 * Login atasan (approval KPI Individu): NIK TP19003, password: password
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

        // User dummy tambahan -- diberi prefix "[dummy]" supaya gampang dibedakan
        // dari data asli nanti. Dipakai KpiIndividuDummySeeder supaya tabel Laporan
        // KPI Individu tidak cuma tampil 1 baris (TP18366) saat testing.
        $jabatanPenjualan = Jabatan::where('departemen_id', 2)->where('kode', '2.1')->first();
        $jabatanProduksi = Jabatan::where('departemen_id', 3)->where('kode', '3.1')->first();

        User::updateOrCreate(
            ['nik' => 'TP18401'],
            [
                'nama' => '[dummy] Siti Penjualan',
                'jabatan' => 'STAF PENJUALAN',
                'departemen' => 'Penjualan',
                'iddep' => 2,
                'departemen_id' => 2,
                'jabatan_id' => $jabatanPenjualan?->id,
                'akses' => 'user',
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );

        User::updateOrCreate(
            ['nik' => 'TP18402'],
            [
                'nama' => '[dummy] Andi Produksi',
                'jabatan' => 'STAF PRODUKSI',
                'departemen' => 'Produksi',
                'iddep' => 3,
                'departemen_id' => 3,
                'jabatan_id' => $jabatanProduksi?->id,
                'akses' => 'user',
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );

        User::updateOrCreate(
            ['nik' => 'TP18403'],
            [
                'nama' => '[dummy] Rina SDM',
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
            ['nik' => 'TP19003'],
            [
                'nama' => 'Atasan Tester',
                'jabatan' => 'MANAGER',
                'departemen' => 'SDM',
                'iddep' => 1,
                'departemen_id' => 1,
                'jabatan_id' => $jabatanManager?->id,
                'akses' => 'atasan',
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );

        // Assignment dev: TP18366 jadi bawahan TP19003, supaya atasan dev punya
        // sesuatu buat langsung dicoba approve/reject saat login pertama.
        AtasanKaryawan::updateOrCreate(
            ['karyawan_nik' => 'TP18366', 'periode' => now()->year],
            ['atasan_nik' => 'TP19003']
        );
    }
}
