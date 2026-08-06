<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\JawabanSoftComp;
use App\Models\SoalSoftComp;
use App\Models\StandarSoftComp;
use App\Models\TipeSoftComp;
use Illuminate\Database\Seeder;

/**
 * DATA DUMMY untuk development lokal -- BUKAN data produksi.
 * Mengisi kategori + soal + opsi jawaban + standar KKJ contoh supaya modul
 * Soft Competency punya data untuk ditampilkan/diuji tanpa input manual.
 *
 * Nama kompetensi contoh diambil dari tangkapan layar sistem lama (SS/Inn/Ing/TW/ST).
 */
class SoftCompMasterSeeder extends Seeder
{
    public function run(): void
    {
        // 3 kategori baku sistem lama (idtipe 1/2/3)
        $inti = TipeSoftComp::updateOrCreate(['nama' => TipeSoftComp::NAMA_INTI], ['urutan' => 1]);
        $peran = TipeSoftComp::updateOrCreate(['nama' => 'Kompetensi Peran'], ['urutan' => 2]);
        $pendukung = TipeSoftComp::updateOrCreate(['nama' => 'Kompetensi Pendukung'], ['urutan' => 3]);

        $daftarSoal = [
            [$inti, 'Stakeholder Satisfaction (SS)', 'Bagaimana kecakapan karyawan yang Anda nilai saat ini dalam memberikan layanan yang terbaik kepada seluruh pemangku kepentingan?', 1],
            [$inti, 'Integrity & Ethics (Ing)', 'Bagaimana kecakapan karyawan yang Anda nilai dalam menjunjung tinggi kejujuran dan etika kerja?', 2],
            [$peran, 'Teamwork & Synergi (TW)', 'Bagaimana kecakapan karyawan yang Anda nilai dalam bekerja sama dan bersinergi dengan rekan kerja?', 3],
            [$peran, 'Strategic Thinking (ST)', 'Bagaimana kecakapan karyawan yang Anda nilai dalam berpikir strategis untuk jangka panjang?', 4],
            [$pendukung, 'Innovation & Total Value Added (Inn)', 'Bagaimana kecakapan karyawan yang Anda nilai dalam menghasilkan inovasi yang memberi nilai tambah?', 5],
        ];

        // Skala 1-4 dipakai sama untuk semua soal; nourut = 5-bobot (pola sistem lama)
        $opsiJawaban = [
            4 => 'Sangat baik, jauh melampaui harapan',
            3 => 'Baik, sesuai harapan',
            2 => 'Cukup, masih perlu perbaikan',
            1 => 'Kurang, jauh di bawah harapan',
        ];

        $soalTersimpan = [];

        foreach ($daftarSoal as [$tipe, $kompetensi, $deskripsi, $urutan]) {
            $soal = SoalSoftComp::updateOrCreate(
                ['kompetensi' => $kompetensi],
                [
                    'tipe_soft_comp_id' => $tipe->id,
                    'deskripsi' => $deskripsi,
                    'urutan' => $urutan,
                ]
            );
            $soalTersimpan[] = $soal;

            foreach ($opsiJawaban as $bobot => $teks) {
                JawabanSoftComp::updateOrCreate(
                    ['soal_soft_comp_id' => $soal->id, 'bobot' => $bobot],
                    ['jawaban' => $teks, 'nourut' => 5 - $bobot]
                );
            }
        }

        // Standar contoh: semua soal x semua jabatan yang ada, std diusulkan dari jenjang
        $jabatanList = Jabatan::all();
        if ($jabatanList->isEmpty()) {
            $this->command?->warn('Belum ada data jabatan, jalankan MasterDataSeeder dulu. Standar KKJ dilewati.');

            return;
        }

        foreach ($jabatanList as $jabatan) {
            foreach ($soalTersimpan as $soal) {
                StandarSoftComp::updateOrCreate(
                    ['soal_soft_comp_id' => $soal->id, 'jabatan_id' => $jabatan->id],
                    ['std' => StandarSoftComp::usulanStd($jabatan->urutan)]
                );
            }
        }
    }
}
