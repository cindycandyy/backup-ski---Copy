<?php

namespace Database\Seeders;

use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * DATA DUMMY untuk development lokal -- BUKAN data produksi.
 * Tujuan: supaya tampilan halaman SKI Karyawan & Laporan KPI Individu admin
 * representatif (variasi tipe KPI, bobot, capaian per kuartal, dan warna progress
 * merah/kuning/hijau) tanpa harus input manual satu-satu dari browser.
 * Aman dijalankan berulang (updateOrCreate berbasis nama+karyawan+periode).
 */
class KpiIndividuDummySeeder extends Seeder
{
    public function run(): void
    {
        $periode = now()->year;

        $this->seedUntuk('TP18366', $periode, [
            [
                'no_urut' => 1,
                'nama' => 'Peningkatan Kualitas Layanan Unit Kerja',
                'sub' => 'Customer Satisfaction Index',
                'tipe_kpi' => 'Teknis Unit Kerja',
                'target' => '85 poin',
                'bobot' => 25,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Parent Cascading',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Mengukur tingkat kepuasan pelanggan internal terhadap layanan unit kerja.',
                'tujuan_kpi' => 'Meningkatkan kualitas layanan secara berkelanjutan.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Rata-rata skor survei kepuasan per kuartal.',
                'capaian' => ['Q1' => 78, 'Q2' => 82, 'Q3' => 88, 'Q4' => null],
            ],
            [
                'no_urut' => 2,
                'nama' => 'Efisiensi Biaya Operasional',
                'sub' => null,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '3 %',
                'bobot' => 20,
                'polaritas' => 'Minimize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Akumulasi',
                'frekuensi' => 'Monthly',
                'definisi' => 'Persentase penghematan biaya operasional dibanding anggaran.',
                'tujuan_kpi' => 'Mendorong efisiensi penggunaan anggaran unit kerja.',
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => '(Anggaran - Realisasi) / Anggaran x 100%.',
                'capaian' => ['Q1' => 35, 'Q2' => null, 'Q3' => null, 'Q4' => null],
            ],
            [
                'no_urut' => 3,
                'nama' => 'Pengembangan Kompetensi Tim',
                'sub' => 'Jumlah Pelatihan Terselesaikan',
                'tipe_kpi' => 'Kepemimpinan',
                'target' => '100 %',
                'bobot' => 15,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Cascading',
                'tipe_target_bulanan' => 'Take Last Known',
                'frekuensi' => 'Semesteran',
                'definisi' => 'Persentase anggota tim yang menyelesaikan program pelatihan wajib.',
                'tujuan_kpi' => 'Memastikan kesiapan kompetensi tim sesuai standar.',
                'tipe_validitas' => 'ACTIVITY',
                'formula_penilaian' => 'Jumlah selesai / jumlah wajib x 100%.',
                'capaian' => ['Q1' => 55, 'Q2' => 60, 'Q3' => 65, 'Q4' => 95],
            ],
            [
                'no_urut' => 4,
                'nama' => 'Ketepatan Waktu Penyelesaian Proyek',
                'sub' => null,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '100 %',
                'bobot' => 40,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Persentase proyek yang selesai sesuai target waktu yang direncanakan.',
                'tujuan_kpi' => 'Menjamin proyek berjalan sesuai linimasa.',
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => 'Jumlah proyek tepat waktu / total proyek x 100%.',
                'capaian' => ['Q1' => null, 'Q2' => null, 'Q3' => null, 'Q4' => null],
            ],
        ]);

        // KPI baru dari TP18366, murni usulan (belum ada capaian), sengaja dibiarkan
        // 'menunggu_atasan' -- supaya atasan dev (TP19003) punya sesuatu buat langsung
        // dicoba approve/reject saat login pertama.
        KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18366', 'periode' => $periode, 'nama' => 'KPI Baru — Menunggu Persetujuan Atasan'],
            [
                'no_urut' => 5,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '100 %',
                'bobot' => 10,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Contoh KPI baru yang diajukan karyawan, masih menunggu approval atasan.',
                'tujuan_kpi' => 'Uji coba alur approval KPI Individu.',
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => 'Belum ditentukan.',
                'status' => 'aktif',
                'status_approval' => 'menunggu_atasan',
            ]
        );

        // [dummy] Siti Penjualan -- capaian tinggi di semua kuartal (hijau).
        $this->seedUntuk('TP18401', $periode, [
            [
                'no_urut' => 1,
                'nama' => '[dummy] Pencapaian Target Penjualan',
                'sub' => null,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '100 %',
                'bobot' => 40,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Persentase capaian target penjualan terhadap target yang ditetapkan.',
                'tujuan_kpi' => 'Memastikan target penjualan tercapai tiap kuartal.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Realisasi penjualan / target penjualan x 100%.',
                'capaian' => ['Q1' => 88, 'Q2' => 92, 'Q3' => 95, 'Q4' => 90],
            ],
            [
                'no_urut' => 2,
                'nama' => '[dummy] Retensi Pelanggan',
                'sub' => null,
                'tipe_kpi' => 'Teknis Unit Kerja',
                'target' => '90 %',
                'bobot' => 30,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Parent Cascading',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Persentase pelanggan lama yang tetap bertransaksi.',
                'tujuan_kpi' => 'Menjaga loyalitas pelanggan.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Jumlah pelanggan bertahan / total pelanggan awal x 100%.',
                'capaian' => ['Q1' => 85, 'Q2' => 89, 'Q3' => null, 'Q4' => null],
            ],
            [
                'no_urut' => 3,
                'nama' => '[dummy] Survey Kepuasan Pelanggan Tahunan',
                'sub' => null,
                'tipe_kpi' => 'Teknis Unit Kerja',
                'target' => '100 %',
                'bobot' => 30,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Parent Cascading',
                'tipe_target_bulanan' => 'Take Last Known',
                'frekuensi' => 'Yearly',
                'definisi' => 'Skor kepuasan pelanggan dari survey tahunan, diukur sekali di akhir periode.',
                'tujuan_kpi' => 'Mengukur kepuasan pelanggan secara menyeluruh dalam satu tahun.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Skor survey kepuasan pelanggan akhir tahun.',
                'capaian' => ['Q1' => null, 'Q2' => null, 'Q3' => null, 'Q4' => 100],
            ],
        ]);

        // [dummy] Andi Produksi -- capaian sedang (kuning).
        $this->seedUntuk('TP18402', $periode, [
            [
                'no_urut' => 1,
                'nama' => '[dummy] Efisiensi Lini Produksi',
                'sub' => null,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '95 %',
                'bobot' => 50,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Monthly',
                'definisi' => 'Persentase output aktual dibanding kapasitas terpasang.',
                'tujuan_kpi' => 'Meningkatkan efisiensi lini produksi.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Output aktual / kapasitas terpasang x 100%.',
                'capaian' => ['Q1' => 60, 'Q2' => 65, 'Q3' => 58, 'Q4' => null],
            ],
            [
                'no_urut' => 2,
                'nama' => '[dummy] Tingkat Cacat Produk',
                'sub' => null,
                'tipe_kpi' => 'Teknis Unit Kerja',
                'target' => '2 %',
                'bobot' => 50,
                'polaritas' => 'Minimize',
                'tipe_cascade' => 'Parent Cascading',
                'tipe_target_bulanan' => 'Akumulasi',
                'frekuensi' => 'Monthly',
                'definisi' => 'Persentase produk cacat dari total produksi.',
                'tujuan_kpi' => 'Menekan tingkat cacat produksi.',
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => 'Jumlah produk cacat / total produksi x 100%.',
                'capaian' => ['Q1' => 55, 'Q2' => 50, 'Q3' => 62, 'Q4' => null],
            ],
        ]);

        // [dummy] Rina SDM -- capaian rendah / belum diisi (merah + kosong).
        $this->seedUntuk('TP18403', $periode, [
            [
                'no_urut' => 1,
                'nama' => '[dummy] Penyelesaian Rekrutmen',
                'sub' => null,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '100 %',
                'bobot' => 45,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Persentase posisi lowong yang berhasil diisi sesuai target waktu.',
                'tujuan_kpi' => 'Memastikan kebutuhan SDM terpenuhi tepat waktu.',
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => 'Posisi terisi tepat waktu / total posisi lowong x 100%.',
                'capaian' => ['Q1' => 25, 'Q2' => 30, 'Q3' => null, 'Q4' => null],
            ],
            [
                'no_urut' => 2,
                'nama' => '[dummy] Administrasi Pelatihan Karyawan',
                'sub' => null,
                'tipe_kpi' => 'Teknis Unit Kerja',
                'target' => '100 %',
                'bobot' => 55,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Parent Cascading',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Semesteran',
                'definisi' => 'Persentase dokumen administrasi pelatihan yang selesai diproses.',
                'tujuan_kpi' => 'Menjaga kelengkapan administrasi pelatihan.',
                'tipe_validitas' => 'ACTIVITY',
                'formula_penilaian' => 'Dokumen selesai / total dokumen x 100%.',
                'capaian' => ['Q1' => null, 'Q2' => null, 'Q3' => null, 'Q4' => null],
            ],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $kpiList
     */
    private function seedUntuk(string $nik, int $periode, array $kpiList): void
    {
        $user = User::firstWhere('nik', $nik);

        if (! $user) {
            $this->command?->warn("User dummy (nik {$nik}) belum ada, jalankan DevUserSeeder dulu.");

            return;
        }

        foreach ($kpiList as $item) {
            $capaian = $item['capaian'];
            unset($item['capaian']);

            $kpi = KpiIndividu::updateOrCreate(
                ['karyawan_id' => $user->nik, 'periode' => $periode, 'nama' => $item['nama']],
                [...$item, 'status' => 'aktif', 'status_approval' => 'aktif']
            );

            foreach ($capaian as $kuartal => $persen) {
                if ($persen === null) {
                    continue;
                }

                KpiCapaianKuartal::updateOrCreate(
                    ['kpi_individu_id' => $kpi->id, 'kuartal' => $kuartal, 'tahun' => $periode],
                    [
                        'persentase_capaian' => $persen,
                        'tanggal_upload' => now(),
                        'diupload_oleh' => $user->nik,
                    ]
                );
            }
        }
    }
}
