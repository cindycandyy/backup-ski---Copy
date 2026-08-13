<?php

namespace Database\Seeders;

use App\Models\JawabanHardComp;
use App\Models\SoalHardComp;
use App\Models\TipeHardComp;
use Illuminate\Database\Seeder;

/**
 * Soal Hard Competency -- data asli, porting dari petunjuk pengerjaan sistem lama
 * (hardc.php:8-9). Tidak ada sesi ujian contoh di sini -- karyawan mengerjakan
 * ujian sungguhan lewat sistem, bukan data seeder.
 */
class HardCompMasterSeeder extends Seeder
{
    public function run(): void
    {
        $sistem = TipeHardComp::updateOrCreate(
            ['nama' => 'Sistem Manajemen dan Health Safety Environment'],
            ['urutan' => 1]
        );
        $produk = TipeHardComp::updateOrCreate(
            ['nama' => 'Product Knowledge'],
            ['urutan' => 2]
        );

        // [tipe, no_soal, pertanyaan, [pilihan...], indeks jawaban benar]
        $daftarSoal = [
            [$sistem, 1, 'Alat Pelindung Diri (APD) wajib yang harus dipakai saat memasuki area produksi adalah?', [
                'Helm, sepatu safety, dan masker', 'Cukup sepatu safety', 'Cukup masker kain', 'Tidak ada kewajiban khusus',
            ], 0],
            [$sistem, 2, 'Standar sistem manajemen mutu yang diterapkan perusahaan adalah?', [
                'ISO 9001', 'ISO 45001', 'ISO 14001', 'ISO 27001',
            ], 0],
            [$sistem, 3, 'Tindakan pertama yang benar saat menemukan tumpahan bahan kimia adalah?', [
                'Melaporkan ke petugas K3 dan mengamankan area', 'Langsung membersihkan dengan tangan kosong', 'Membiarkannya menguap sendiri', 'Menyiramnya dengan air ke saluran pembuangan',
            ], 0],
            [$sistem, 4, 'Limbah B3 hasil produksi harus dikelola dengan cara?', [
                'Diserahkan ke pihak pengolah berizin', 'Dibuang ke tempat sampah umum', 'Dibakar di area terbuka', 'Ditimbun di belakang pabrik',
            ], 0],
            [$produk, 1, 'Produk utama yang diproduksi PT Petrosida Gresik adalah?', [
                'Pestisida dan bahan aktif pertanian', 'Semen dan bahan bangunan', 'Pupuk urea subsidi', 'Bahan bakar minyak',
            ], 0],
            [$produk, 2, 'Fungsi utama herbisida pada budidaya tanaman adalah?', [
                'Mengendalikan gulma', 'Mengendalikan hama serangga', 'Mengendalikan penyakit jamur', 'Menambah unsur hara tanah',
            ], 0],
            [$produk, 3, 'Informasi yang wajib tercantum pada kemasan produk pestisida adalah?', [
                'Nomor pendaftaran dan petunjuk keselamatan', 'Hanya nama produk', 'Hanya harga jual', 'Hanya nama distributor',
            ], 0],
            [$produk, 4, 'Insektisida digunakan untuk mengendalikan?', [
                'Hama serangga', 'Gulma', 'Penyakit bakteri', 'Kekurangan unsur hara',
            ], 0],
        ];

        // Sistem lama memakai 20 soal x 5 poin = 100 per set. Contoh di sini hanya 4 soal
        // per set, jadi poinnya dinaikkan supaya skor penuh tetap 100 dan nilai KKJ contoh
        // masuk akal (bukan 0.8 dari 4). Di data asli cukup pakai POIN_BENAR.
        $poinBenar = (int) (100 / (count($daftarSoal) / 2));

        foreach ($daftarSoal as [$tipe, $noSoal, $pertanyaan, $pilihan, $indeksBenar]) {
            $soal = SoalHardComp::updateOrCreate(
                ['tipe_hard_comp_id' => $tipe->id, 'no_soal' => $noSoal],
                ['soal' => $pertanyaan, 'aktif' => true]
            );

            foreach ($pilihan as $i => $teks) {
                JawabanHardComp::updateOrCreate(
                    ['soal_hard_comp_id' => $soal->id, 'nourut' => $i + 1],
                    ['jawaban' => $teks, 'nilai' => $i === $indeksBenar ? $poinBenar : 0]
                );
            }
        }
    }
}
