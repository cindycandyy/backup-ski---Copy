<?php

namespace Database\Seeders;

use App\Models\JawabanSki;
use App\Models\PenilaianDetailSki;
use App\Models\PenilaianSki;
use App\Models\SoalSki;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * DATA DUMMY untuk development lokal -- BUKAN data produksi.
 * Melengkapi soal kedua dari SkiEvidenceDummySeeder (sudah app='y' + 1 evidence)
 * dengan opsi jawaban skala 1-4, supaya siap dipakai untuk uji coba Proses Penilaian
 * tanpa perlu setup manual dari browser.
 *
 * Irisan 4b: juga membuat 1 sesi penilaian_ski yang SUDAH tersimpan='y' (final),
 * supaya modul Verifikasi SDM (approver TP19002) bisa langsung diuji tanpa perlu
 * login sebagai penilai dan mengisi jawaban secara manual dulu.
 */
class PenilaianSkiDummySeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstWhere('nik', 'TP18366');
        $penilai = User::firstWhere('nik', 'TP19001');
        if (! $user || ! $penilai) {
            $this->command?->warn('User dummy (TP18366/TP19001) belum ada, jalankan DevUserSeeder dulu.');

            return;
        }

        $periode = now()->year;

        $soal = SoalSki::where('periode', $periode)
            ->where('nik', $user->nik)
            ->where('soal', 'Menyusun laporan evaluasi kinerja triwulanan')
            ->first();

        if (! $soal) {
            $this->command?->warn('Soal dummy dari SkiEvidenceDummySeeder belum ada, jalankan seeder itu dulu.');

            return;
        }

        $jawabanOpsi = [
            4 => 'Laporan selesai jauh lebih cepat dan sangat komprehensif',
            3 => 'Laporan selesai tepat waktu sesuai standar',
            2 => 'Laporan selesai dengan sedikit keterlambatan',
            1 => 'Laporan selesai dengan keterlambatan signifikan',
        ];

        foreach ($jawabanOpsi as $bobot => $teks) {
            JawabanSki::updateOrCreate(
                ['soal_ski_id' => $soal->id, 'bobot' => $bobot],
                ['jawaban' => $teks, 'nourut' => 5 - $bobot]
            );
        }

        $sesi = PenilaianSki::updateOrCreate(
            [
                'nikpenilai' => $penilai->nik,
                'nik' => $user->nik,
                'periode' => $periode,
                'quarter' => 'Q1',
            ],
            ['tgl' => now(), 'status' => 'selesai', 'tersimpan' => 'y']
        );

        $jawabanTerbaik = JawabanSki::where('soal_ski_id', $soal->id)->where('bobot', 3)->first();
        if ($jawabanTerbaik) {
            PenilaianDetailSki::updateOrCreate(
                ['penilaian_ski_id' => $sesi->idpenilaian, 'soal_ski_id' => $soal->id],
                ['jawaban_ski_id' => $jawabanTerbaik->id, 'bobot' => $jawabanTerbaik->bobot]
            );
        }
    }
}
