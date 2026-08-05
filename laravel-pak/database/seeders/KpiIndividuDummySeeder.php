<?php

namespace Database\Seeders;

use App\Models\KpiCapaianKuartal;
use App\Models\KpiIndividu;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * DATA DUMMY untuk development lokal -- BUKAN data produksi.
 * Tujuan: supaya tampilan halaman SKI Karyawan representatif (variasi tipe KPI,
 * bobot, dan capaian per kuartal) tanpa harus input manual satu-satu dari browser.
 * Aman dijalankan berulang (updateOrCreate berbasis nama+karyawan+periode).
 */
class KpiIndividuDummySeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstWhere('nik', '1234567890');

        if (! $user) {
            $this->command?->warn('User dummy (nik 1234567890) belum ada, jalankan DevUserSeeder dulu.');

            return;
        }

        $periode = now()->year;

        $kpiList = [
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
        ];

        foreach ($kpiList as $item) {
            $capaian = $item['capaian'];
            unset($item['capaian']);

            $kpi = KpiIndividu::updateOrCreate(
                ['karyawan_id' => $user->nik, 'periode' => $periode, 'nama' => $item['nama']],
                [...$item, 'status' => 'aktif']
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
