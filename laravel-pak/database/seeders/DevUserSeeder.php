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
 * Login atasan level 2 (approve hasil kerja TP19003): NIK TP19004, password: password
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

        // Batch tambahan (TP18404-18408) -- murni utk memperbanyak baris di tabel rekap
        // Laporan admin & variasi status approval, biar pagination pakTabel kepakai beneran.
        $karyawanTambahan = [
            ['nik' => 'TP18404', 'nama' => '[dummy] Dedi Marketing', 'jabatan' => 'STAF PENJUALAN', 'departemen' => 'Penjualan', 'departemen_id' => 2, 'jabatan_id' => $jabatanPenjualan?->id],
            ['nik' => 'TP18405', 'nama' => '[dummy] Wati Gudang', 'jabatan' => 'STAF PRODUKSI', 'departemen' => 'Produksi', 'departemen_id' => 3, 'jabatan_id' => $jabatanProduksi?->id],
            ['nik' => 'TP18406', 'nama' => '[dummy] Hendra Finance', 'jabatan' => 'PELAKSANA', 'departemen' => 'SDM', 'departemen_id' => 1, 'jabatan_id' => $jabatanPelaksana?->id],
            ['nik' => 'TP18407', 'nama' => '[dummy] Lestari QC', 'jabatan' => 'STAF PRODUKSI', 'departemen' => 'Produksi', 'departemen_id' => 3, 'jabatan_id' => $jabatanProduksi?->id],
            ['nik' => 'TP18408', 'nama' => '[dummy] Yusuf Sales', 'jabatan' => 'STAF PENJUALAN', 'departemen' => 'Penjualan', 'departemen_id' => 2, 'jabatan_id' => $jabatanPenjualan?->id],
        ];
        foreach ($karyawanTambahan as $k) {
            User::updateOrCreate(
                ['nik' => $k['nik']],
                [
                    'nama' => $k['nama'],
                    'jabatan' => $k['jabatan'],
                    'departemen' => $k['departemen'],
                    'iddep' => $k['departemen_id'],
                    'departemen_id' => $k['departemen_id'],
                    'jabatan_id' => $k['jabatan_id'],
                    'akses' => 'user',
                    'password' => Hash::make('password'),
                    'password_migrated' => true,
                    'aktif' => true,
                ]
            );
        }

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

        User::updateOrCreate(
            ['nik' => 'TP19004'],
            [
                'nama' => 'Atasan Level 2 Tester',
                'jabatan' => 'DIREKTUR',
                'departemen' => 'SDM',
                'iddep' => 1,
                'departemen_id' => 1,
                'akses' => 'atasan',
                'password' => Hash::make('password'),
                'password_migrated' => true,
                'aktif' => true,
            ]
        );

        // Assignment dev: semua karyawan dummy jadi anggota tim TP19003, supaya Dashboard
        // Atasan (pilih karyawan / persetujuan / progress / riwayat) representatif saat
        // testing, bukan cuma 1 baris. TP19003 sendiri py atasan TP19004 -- rantai
        // penilaian capaian 3 tingkat (karyawan -> atasan langsung -> atasan dari atasan)
        // bisa dicoba penuh.
        foreach (['TP18366', 'TP18401', 'TP18402', 'TP18403', 'TP18404', 'TP18405', 'TP18406', 'TP18407', 'TP18408'] as $karyawanNik) {
            AtasanKaryawan::updateOrCreate(
                ['karyawan_nik' => $karyawanNik, 'periode' => now()->year],
                ['atasan_nik' => 'TP19003']
            );
        }

        AtasanKaryawan::updateOrCreate(
            ['karyawan_nik' => 'TP19003', 'periode' => now()->year],
            ['atasan_nik' => 'TP19004']
        );
    }
}
