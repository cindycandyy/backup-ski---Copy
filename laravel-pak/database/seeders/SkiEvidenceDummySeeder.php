<?php

namespace Database\Seeders;

use App\Models\SkiEvidence;
use App\Models\SoalSki;
use App\Models\StandarPegSki;
use App\Models\TipeSki;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * DATA DUMMY untuk development lokal -- BUKAN data produksi.
 * Soal baru & sudah diapprove (app='y') supaya tombol Upload Evidence langsung aktif
 * -- tidak mengubah soal dari SkiMasterDummySeeder (yang sengaja app='n' untuk uji approval).
 */
class SkiEvidenceDummySeeder extends Seeder
{
    public function run(): void
    {
        $tipeKinerja = TipeSki::firstOrCreate(['tipe' => 'Target Kinerja']);
        $user = User::firstWhere('nik', 'TP18366');

        if (! $user) {
            $this->command?->warn('User dummy (nik TP18366) belum ada, jalankan DevUserSeeder dulu.');

            return;
        }

        $periode = now()->year;

        $soal = SoalSki::updateOrCreate(
            [
                'periode' => $periode,
                'nik' => $user->nik,
                'tipe_ski_id' => $tipeKinerja->id,
                'soal' => 'Menyusun laporan evaluasi kinerja triwulanan',
            ],
            [
                'iddep' => $user->iddep,
                'jabatan' => $user->jabatan,
            ]
        );

        StandarPegSki::updateOrCreate(
            ['soal_ski_id' => $soal->id, 'iddep' => $user->iddep, 'nik' => $user->nik],
            [
                'nama_jabatan' => $user->jabatan,
                'periode' => $periode,
                'app' => 'y',
                'penjelasan' => 'Laporan telah disusun dan diserahkan ke atasan tepat waktu.',
            ]
        );

        $namaFile = "{$periode}_{$user->nik}_{$soal->id}_dummy.pdf";
        if (! Storage::disk('public')->exists("fileSki/{$namaFile}")) {
            Storage::disk('public')->put("fileSki/{$namaFile}", '%PDF-1.4 dummy file untuk seeding lokal');
        }

        SkiEvidence::updateOrCreate(
            ['soal_ski_id' => $soal->id, 'nik' => $user->nik, 'periode' => $periode, 'file_path' => $namaFile],
            [
                'nama_file' => 'Laporan Evaluasi Q1 (dummy)',
                'uploaded_by' => $user->nik,
            ]
        );
    }
}
