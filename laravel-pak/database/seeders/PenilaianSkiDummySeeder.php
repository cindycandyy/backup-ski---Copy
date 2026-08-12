<?php

namespace Database\Seeders;

use App\Models\HasilPenilaianSki;
use App\Models\JawabanSki;
use App\Models\MenilaiSki;
use App\Models\PenilaianDetailSki;
use App\Models\PenilaianSki;
use App\Models\SkiEvidence;
use App\Models\SoalSki;
use App\Models\StandarPegSki;
use App\Models\TipeSki;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * DATA DUMMY untuk development lokal -- BUKAN data produksi.
 * Melengkapi soal kedua dari SkiEvidenceDummySeeder (sudah app='y' + 1 evidence)
 * dengan opsi jawaban skala 1-4, supaya siap dipakai untuk uji coba Proses Penilaian
 * tanpa perlu setup manual dari browser.
 *
 * Irisan 4b: juga membuat beberapa sesi penilaian_ski dgn variasi status (proses/menunggu
 * verifikasi/final terverifikasi), supaya dashboard admin & modul Verifikasi (TP19002)
 * py antrian & rekap yg representatif, bukan cuma 1 baris.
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

        $this->seedTimBanyakStatus($periode);
    }

    /**
     * Tim dummy (TP18401-TP18408, dari DevUserSeeder) dinilai oleh TP19003, diverifikasi
     * TP19002 -- variasi status: proses (draft), selesai menunggu verifikasi, dan sudah
     * terverifikasi, supaya dashboard admin & modul Verifikasi py antrian representatif.
     */
    private function seedTimBanyakStatus(int $periode): void
    {
        $penilaiTim = User::firstWhere('nik', 'TP19003');
        $approver = User::firstWhere('nik', 'TP19002');

        if (! $penilaiTim || ! $approver) {
            $this->command?->warn('User dummy (TP19003/TP19002) belum ada, jalankan DevUserSeeder dulu.');

            return;
        }

        $tipeKinerja = TipeSki::firstOrCreate(['tipe' => 'Target Kinerja']);

        // [nik, status_sesi, tersimpan, verifikasi]
        $rencana = [
            ['nik' => 'TP18401', 'status' => 'proses', 'tersimpan' => 'n', 'verifikasi' => 'n'],
            ['nik' => 'TP18402', 'status' => 'proses', 'tersimpan' => 'n', 'verifikasi' => 'n'],
            ['nik' => 'TP18403', 'status' => 'selesai', 'tersimpan' => 'y', 'verifikasi' => 'n'],
            ['nik' => 'TP18404', 'status' => 'selesai', 'tersimpan' => 'y', 'verifikasi' => 'n'],
            ['nik' => 'TP18405', 'status' => 'selesai', 'tersimpan' => 'y', 'verifikasi' => 'y'],
            ['nik' => 'TP18406', 'status' => 'selesai', 'tersimpan' => 'y', 'verifikasi' => 'y'],
        ];

        foreach ($rencana as $r) {
            $subjek = User::firstWhere('nik', $r['nik']);
            if (! $subjek) {
                continue;
            }

            MenilaiSki::updateOrCreate(
                ['nikmenilai' => $subjek->nik, 'periode' => $periode],
                ['penilai' => $penilaiTim->nik, 'approver' => $approver->nik]
            );

            $soal = SoalSki::updateOrCreate(
                [
                    'periode' => $periode,
                    'nik' => $subjek->nik,
                    'tipe_ski_id' => $tipeKinerja->id,
                    'soal' => 'Menyelesaikan target kerja sesuai standar unit',
                ],
                ['iddep' => $subjek->iddep, 'jabatan' => $subjek->jabatan]
            );

            $jawabanOpsi = [
                4 => 'Selesai jauh melampaui standar', 3 => 'Selesai sesuai standar',
                2 => 'Selesai di bawah standar', 1 => 'Tidak selesai sesuai standar',
            ];
            foreach ($jawabanOpsi as $bobot => $teks) {
                JawabanSki::updateOrCreate(
                    ['soal_ski_id' => $soal->id, 'bobot' => $bobot],
                    ['jawaban' => $teks, 'nourut' => 5 - $bobot]
                );
            }

            StandarPegSki::updateOrCreate(
                ['soal_ski_id' => $soal->id, 'iddep' => $subjek->iddep, 'nik' => $subjek->nik],
                ['nama_jabatan' => $subjek->jabatan, 'periode' => $periode, 'app' => 'y']
            );

            $namaFile = "{$periode}_{$subjek->nik}_{$soal->id}_dummy.pdf";
            if (! Storage::disk('public')->exists("fileSki/{$namaFile}")) {
                Storage::disk('public')->put("fileSki/{$namaFile}", '%PDF-1.4 dummy file untuk seeding lokal');
            }
            SkiEvidence::updateOrCreate(
                ['soal_ski_id' => $soal->id, 'nik' => $subjek->nik, 'periode' => $periode, 'file_path' => $namaFile],
                ['nama_file' => 'Evidence Target Kerja (dummy)', 'uploaded_by' => $subjek->nik]
            );

            $sesiTim = PenilaianSki::updateOrCreate(
                ['nikpenilai' => $penilaiTim->nik, 'nik' => $subjek->nik, 'periode' => $periode, 'quarter' => 'Q1'],
                [
                    'tgl' => now(),
                    'status' => $r['status'],
                    'tersimpan' => $r['tersimpan'],
                    'verifikasi' => $r['verifikasi'],
                    'verifikator' => $r['verifikasi'] === 'y' ? $approver->nik : null,
                    'tgl_verifikasi' => $r['verifikasi'] === 'y' ? now() : null,
                ]
            );

            if ($r['tersimpan'] === 'y') {
                $jawabanDipilih = JawabanSki::where('soal_ski_id', $soal->id)->where('bobot', 3)->first();
                if ($jawabanDipilih) {
                    PenilaianDetailSki::updateOrCreate(
                        ['penilaian_ski_id' => $sesiTim->idpenilaian, 'soal_ski_id' => $soal->id],
                        ['jawaban_ski_id' => $jawabanDipilih->id, 'bobot' => $jawabanDipilih->bobot]
                    );

                    // Sesi yang sudah diverifikasi butuh baris hasil_penilaian_ski juga --
                    // normalnya di-generate VerifikasiSkiController::verifikasi(), tapi krn
                    // seeder set verifikasi='y' langsung (skip alur approver manual), agregat
                    // hasil perlu dibuat manual di sini spy modul Hasil py data konsisten.
                    if ($r['verifikasi'] === 'y') {
                        HasilPenilaianSki::updateOrCreate(
                            [
                                'nik' => $subjek->nik,
                                'periode' => $periode,
                                'quarter' => 'Q1',
                                'soal_ski_id' => $soal->id,
                            ],
                            ['nikpenilai' => $penilaiTim->nik, 'bobot' => $jawabanDipilih->bobot]
                        );
                    }
                }
            }
        }
    }
}
