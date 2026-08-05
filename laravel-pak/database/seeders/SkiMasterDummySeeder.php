<?php

namespace Database\Seeders;

use App\Models\JawabanSki;
use App\Models\MenilaiSki;
use App\Models\SoalSki;
use App\Models\StandarPegSki;
use App\Models\TipeSki;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * DATA DUMMY untuk development lokal -- BUKAN data produksi.
 * Tujuan: supaya modul Master Soal SKI + Standar SKI + Approval punya data
 * untuk ditampilkan/diuji tanpa perlu input manual dari browser.
 */
class SkiMasterDummySeeder extends Seeder
{
    public function run(): void
    {
        $tipeKinerja = TipeSki::firstOrCreate(['tipe' => 'Target Kinerja']);
        TipeSki::firstOrCreate(['tipe' => 'Target Wajib']);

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
                'soal' => 'Menyelesaikan proyek sesuai target waktu yang direncanakan',
            ],
            [
                'iddep' => $user->iddep,
                'jabatan' => $user->jabatan,
            ]
        );

        // 4 opsi jawaban skala 1-4, nourut = 5-bobot (pola dari jawab_ski_user.php lama)
        $jawabanOpsi = [
            4 => 'Selesai jauh lebih cepat dari target waktu',
            3 => 'Selesai tepat waktu sesuai target',
            2 => 'Selesai dengan sedikit keterlambatan',
            1 => 'Selesai dengan keterlambatan signifikan',
        ];

        foreach ($jawabanOpsi as $bobot => $teks) {
            JawabanSki::updateOrCreate(
                ['soal_ski_id' => $soal->id, 'bobot' => $bobot],
                ['jawaban' => $teks, 'nourut' => 5 - $bobot]
            );
        }

        StandarPegSki::updateOrCreate(
            ['soal_ski_id' => $soal->id, 'iddep' => $user->iddep, 'nik' => $user->nik],
            [
                'nama_jabatan' => $user->jabatan,
                'periode' => $periode,
                'app' => 'n',
            ]
        );

        // Irisan 2: assignment penilai dummy -- user biasa dinilai oleh admin
        // Irisan 4b: approver dummy terpisah (TP19002) supaya verifikasi bisa diuji tanpa setup manual
        // (penilai != approver adalah aturan bisnis wajib, lihat SimpanMenilaiSkiRequest)
        $admin = User::firstWhere('nik', 'TP19001');
        $approver = User::firstWhere('nik', 'TP19002');
        if ($admin && $approver) {
            MenilaiSki::updateOrCreate(
                ['nikmenilai' => $user->nik, 'periode' => $periode],
                ['penilai' => $admin->nik, 'approver' => $approver->nik]
            );
        }
    }
}
