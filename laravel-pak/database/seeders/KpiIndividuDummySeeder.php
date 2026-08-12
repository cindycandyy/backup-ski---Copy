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

        // Variasi status approval tambahan utk bawahan atasan dev (TP19003), supaya
        // ketiga tab dashboard Atasan (Menunggu Approval/Progress/Riwayat) ada isinya:
        // - Siti Penjualan: 1 KPI sudah di-approve atasan, menunggu admin (riwayat + belum aktif)
        // - Andi Produksi: 1 KPI ditolak atasan dgn catatan (riwayat)
        // - Andi Produksi: 1 KPI baru, masih menunggu approval atasan (tab pending)
        KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18401', 'periode' => $periode, 'nama' => '[dummy] Perluasan Wilayah Pemasaran'],
            [
                'no_urut' => 4,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '3 wilayah baru',
                'bobot' => 20,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Jumlah wilayah pemasaran baru yang berhasil dibuka.',
                'tujuan_kpi' => 'Memperluas jangkauan pasar.',
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => 'Jumlah wilayah baru dibuka.',
                'status' => 'aktif',
                'status_approval' => 'menunggu_admin',
                'skor_atasan' => 4,
            ]
        );

        KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18402', 'periode' => $periode, 'nama' => '[dummy] Pengadaan Mesin Baru'],
            [
                'no_urut' => 3,
                'tipe_kpi' => 'Teknis Unit Kerja',
                'target' => '1 unit',
                'bobot' => 25,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Parent Cascading',
                'tipe_target_bulanan' => 'Take Last Known',
                'frekuensi' => 'Yearly',
                'definisi' => 'Pengadaan mesin produksi baru untuk menambah kapasitas.',
                'tujuan_kpi' => 'Meningkatkan kapasitas produksi.',
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => 'Realisasi pengadaan mesin.',
                'status' => 'aktif',
                'status_approval' => 'ditolak',
                'skor_atasan' => 2,
                'catatan_penolakan' => 'Anggaran belum disetujui SDM, ajukan lagi setelah ada persetujuan anggaran.',
                'ditolak_oleh' => 'TP19003',
            ]
        );

        KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18402', 'periode' => $periode, 'nama' => '[dummy] Pelatihan K3 Operator Mesin'],
            [
                'no_urut' => 4,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '100 %',
                'bobot' => 15,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Semesteran',
                'definisi' => 'Persentase operator mesin yang lulus pelatihan K3.',
                'tujuan_kpi' => 'Menjamin keselamatan kerja operator.',
                'tipe_validitas' => 'ACTIVITY',
                'formula_penilaian' => 'Jumlah lulus / total operator x 100%.',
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

        // Beberapa KPI [dummy] Rina SDM ganti status_approval-nya jadi menunggu_atasan_2
        // (multi-KPI per orang) supaya tab Atasan 2/Admin (baru dirombak jadi per-orang)
        // punya kartu dgn >1 KPI sekaligus, bukan cuma 1 baris.
        KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18403', 'periode' => $periode, 'nama' => '[dummy] Onboarding Karyawan Baru'],
            [
                'no_urut' => 3,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '100 %',
                'bobot' => 20,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Persentase karyawan baru yang menyelesaikan program onboarding.',
                'tujuan_kpi' => 'Memastikan karyawan baru siap bekerja sesuai standar.',
                'tipe_validitas' => 'ACTIVITY',
                'formula_penilaian' => 'Jumlah selesai onboarding / total karyawan baru x 100%.',
                'status' => 'aktif',
                'status_approval' => 'menunggu_atasan_2',
                'skor_atasan' => 3,
            ]
        );
        KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18403', 'periode' => $periode, 'nama' => '[dummy] Update Kebijakan SDM'],
            [
                'no_urut' => 4,
                'tipe_kpi' => 'Teknis Unit Kerja',
                'target' => '100 %',
                'bobot' => 15,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Parent Cascading',
                'tipe_target_bulanan' => 'Take Last Known',
                'frekuensi' => 'Semesteran',
                'definisi' => 'Persentase kebijakan SDM yang berhasil diperbarui sesuai regulasi terbaru.',
                'tujuan_kpi' => 'Menjaga kepatuhan kebijakan SDM.',
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => 'Jumlah kebijakan diperbarui / total kebijakan x 100%.',
                'status' => 'aktif',
                'status_approval' => 'menunggu_atasan_2',
                'skor_atasan' => 4,
            ]
        );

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

        // [dummy] Dedi Marketing -- KPI baru, masih menunggu approval Atasan 1 (tab Fase 1 B).
        KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18404', 'periode' => $periode, 'nama' => '[dummy] Ekspansi Reseller Baru'],
            [
                'no_urut' => 1,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '10 reseller',
                'bobot' => 30,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Jumlah reseller baru yang berhasil direkrut.',
                'tujuan_kpi' => 'Memperluas jaringan distribusi.',
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => 'Jumlah reseller baru terdaftar.',
                'status' => 'aktif',
                'status_approval' => 'menunggu_atasan',
            ]
        );
        KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18404', 'periode' => $periode, 'nama' => '[dummy] Optimalisasi Iklan Digital'],
            [
                'no_urut' => 2,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '5 % CTR',
                'bobot' => 25,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Monthly',
                'definisi' => 'Click-through rate rata-rata kampanye iklan digital.',
                'tujuan_kpi' => 'Meningkatkan efektivitas belanja iklan.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Total klik / total tayang x 100%.',
                'status' => 'aktif',
                'status_approval' => 'menunggu_atasan',
            ]
        );

        // [dummy] Wati Gudang -- 3 KPI sekaligus menunggu_admin (multi-KPI per orang, dgn
        // catatan_atasan_2 terisi) supaya kartu grouped admin representatif.
        foreach ([
            ['no_urut' => 1, 'nama' => '[dummy] Akurasi Stok Gudang', 'target' => '99 %', 'bobot' => 35, 'validitas' => 'SISTEM'],
            ['no_urut' => 2, 'nama' => '[dummy] Ketepatan Pengiriman Barang', 'target' => '95 %', 'bobot' => 35, 'validitas' => 'DOKUMEN'],
            ['no_urut' => 3, 'nama' => '[dummy] Kebersihan & K3 Gudang', 'target' => '100 %', 'bobot' => 30, 'validitas' => 'ACTIVITY'],
        ] as $item) {
            KpiIndividu::updateOrCreate(
                ['karyawan_id' => 'TP18405', 'periode' => $periode, 'nama' => $item['nama']],
                [
                    'no_urut' => $item['no_urut'],
                    'tipe_kpi' => 'Teknis Individu',
                    'target' => $item['target'],
                    'bobot' => $item['bobot'],
                    'polaritas' => 'Maximize',
                    'tipe_cascade' => 'Direct',
                    'tipe_target_bulanan' => 'Rata-rata',
                    'frekuensi' => 'Quarterly',
                    'definisi' => 'Contoh KPI gudang utk data dummy (multi-KPI per orang).',
                    'tujuan_kpi' => 'Uji coba tampilan grouped Fase 1 Admin.',
                    'tipe_validitas' => $item['validitas'],
                    'formula_penilaian' => 'Belum ditentukan.',
                    'status' => 'aktif',
                    'status_approval' => 'menunggu_admin',
                    'skor_atasan' => 3,
                    'skor_atasan_2' => 4,
                    'disetujui_atasan_2_oleh' => 'TP19004',
                    'catatan_atasan_2' => 'Ok, lanjut ke admin.',
                ]
            );
        }

        // [dummy] Hendra Finance -- capaian aktif dgn variasi status_penilaian Fase 2 lengkap
        // (menunggu_atasan_1/2/admin/disetujui/dikembalikan) supaya dashboard atasan &
        // admin py contoh nyata semua status evidence, bukan cuma persentase_capaian polos.
        $kpiFinance = KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18406', 'periode' => $periode, 'nama' => '[dummy] Akurasi Laporan Keuangan Bulanan'],
            [
                'no_urut' => 1,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '100 %',
                'bobot' => 40,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Persentase laporan keuangan bulanan tanpa revisi.',
                'tujuan_kpi' => 'Menjaga akurasi pelaporan keuangan.',
                'tipe_validitas' => 'DOKUMEN',
                'formula_penilaian' => 'Laporan tanpa revisi / total laporan x 100%.',
                'status' => 'aktif',
                'status_approval' => 'aktif',
            ]
        );
        $this->seedCapaianFase2($kpiFinance, $periode, [
            'Q1' => ['persentase' => 90, 'klaim_skor' => 4, 'status' => 'disetujui', 'skor_final' => 4, 'dinilai_oleh' => 'TP19003', 'disetujui_oleh' => 'TP19004'],
            'Q2' => ['persentase' => 75, 'klaim_skor' => 3, 'status' => 'menunggu_admin', 'skor_final' => 3, 'dinilai_oleh' => 'TP19003', 'disetujui_oleh' => 'TP19004'],
            'Q3' => ['persentase' => 63, 'klaim_skor' => 3, 'status' => 'menunggu_atasan_2', 'skor_final' => 3, 'dinilai_oleh' => 'TP19003'],
            'Q4' => ['persentase' => 38, 'klaim_skor' => 2, 'status' => 'menunggu_atasan_1'],
        ]);

        $kpiFinance2 = KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18406', 'periode' => $periode, 'nama' => '[dummy] Efisiensi Penagihan Piutang'],
            [
                'no_urut' => 2,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '90 %',
                'bobot' => 30,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Persentase piutang tertagih tepat waktu.',
                'tujuan_kpi' => 'Menjaga arus kas perusahaan.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Piutang tertagih / total piutang jatuh tempo x 100%.',
                'status' => 'aktif',
                'status_approval' => 'aktif',
            ]
        );
        $this->seedCapaianFase2($kpiFinance2, $periode, [
            'Q1' => ['persentase' => 38, 'klaim_skor' => 2, 'status' => 'dikembalikan', 'dikembalikan_oleh' => 'TP19003', 'catatan_pengembalian' => 'Dokumen bukti penagihan blm lengkap, mohon dilengkapi.'],
        ]);

        // [dummy] Lestari QC -- 1 KPI aktif dgn capaian menunggu_atasan_2 (utk tab Fase 2
        // Atasan 2, sekaligus nambah baris di list persetujuan capaian bareng Hendra Q3).
        $kpiQc = KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18407', 'periode' => $periode, 'nama' => '[dummy] Waktu Respons Komplain Kualitas'],
            [
                'no_urut' => 3,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '24 jam',
                'bobot' => 15,
                'polaritas' => 'Minimize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Rata-rata waktu tanggap terhadap komplain kualitas dari unit lain.',
                'tujuan_kpi' => 'Mempercepat penanganan komplain kualitas.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Total waktu tanggap / jumlah komplain.',
                'status' => 'aktif',
                'status_approval' => 'aktif',
            ]
        );
        $this->seedCapaianFase2($kpiQc, $periode, [
            'Q1' => ['persentase' => 88, 'klaim_skor' => 4, 'status' => 'menunggu_atasan_2', 'skor_final' => 4, 'dinilai_oleh' => 'TP19003'],
        ]);

        // [dummy] Yusuf Sales -- 1 KPI aktif dgn capaian menunggu_atasan_2 juga, supaya
        // list persetujuan Fase 2 Atasan 2 (TP19004) py >2 item dari karyawan berbeda.
        $kpiSalesAktif = KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18408', 'periode' => $periode, 'nama' => '[dummy] Konversi Leads ke Penjualan'],
            [
                'no_urut' => 2,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '25 %',
                'bobot' => 30,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Persentase leads yang berhasil dikonversi menjadi penjualan.',
                'tujuan_kpi' => 'Meningkatkan efektivitas proses penjualan.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Jumlah leads terkonversi / total leads x 100%.',
                'status' => 'aktif',
                'status_approval' => 'aktif',
            ]
        );
        $this->seedCapaianFase2($kpiSalesAktif, $periode, [
            'Q1' => ['persentase' => 63, 'klaim_skor' => 3, 'status' => 'menunggu_atasan_2', 'skor_final' => 3, 'dinilai_oleh' => 'TP19003'],
        ]);

        // [dummy] Lestari QC -- riwayat campuran (aktif & ditolak) supaya tab Riwayat Atasan tidak kosong.
        KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18407', 'periode' => $periode, 'nama' => '[dummy] Tingkat Lolos QC'],
            [
                'no_urut' => 1,
                'tipe_kpi' => 'Teknis Unit Kerja',
                'target' => '98 %',
                'bobot' => 50,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Parent Cascading',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Monthly',
                'definisi' => 'Persentase produk yang lolos quality control tanpa cacat.',
                'tujuan_kpi' => 'Menjaga standar kualitas produk.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Produk lolos QC / total diperiksa x 100%.',
                'status' => 'aktif',
                'status_approval' => 'aktif',
                'skor_atasan' => 4,
                'skor_atasan_2' => 4,
                'disetujui_atasan_2_oleh' => 'TP19004',
                'catatan_atasan_2' => 'Baik, sesuai standar.',
            ]
        );
        KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18407', 'periode' => $periode, 'nama' => '[dummy] Waktu Inspeksi Rata-rata'],
            [
                'no_urut' => 2,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '15 menit',
                'bobot' => 20,
                'polaritas' => 'Minimize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Rata-rata waktu inspeksi per batch produksi.',
                'tujuan_kpi' => 'Mempercepat proses QC tanpa mengurangi akurasi.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Total waktu inspeksi / jumlah batch.',
                'status' => 'aktif',
                'status_approval' => 'ditolak',
                'skor_atasan' => 2,
                'catatan_penolakan' => 'Target belum realistis dibanding kapasitas tim QC saat ini.',
                'ditolak_oleh' => 'TP19003',
            ]
        );

        // [dummy] Yusuf Sales -- KPI baru menunggu Atasan 1, sengaja tanpa data lain, supaya
        // ada contoh karyawan yg "kosong" (baru mulai) di tabel rekap admin.
        KpiIndividu::updateOrCreate(
            ['karyawan_id' => 'TP18408', 'periode' => $periode, 'nama' => '[dummy] Pencapaian Target Leads'],
            [
                'no_urut' => 1,
                'tipe_kpi' => 'Teknis Individu',
                'target' => '50 leads',
                'bobot' => 35,
                'polaritas' => 'Maximize',
                'tipe_cascade' => 'Direct',
                'tipe_target_bulanan' => 'Rata-rata',
                'frekuensi' => 'Quarterly',
                'definisi' => 'Jumlah leads baru yang berhasil dikumpulkan.',
                'tujuan_kpi' => 'Menambah jumlah calon pelanggan potensial.',
                'tipe_validitas' => 'SISTEM',
                'formula_penilaian' => 'Jumlah leads terkumpul.',
                'status' => 'aktif',
                'status_approval' => 'menunggu_atasan',
            ]
        );
    }

    /**
     * Isi capaian kuartal skema Fase 2 lengkap (klaim_skor, status_penilaian, dst) --
     * beda dari seedUntuk() yg cuma isi persentase_capaian polos (skema lama, tetap
     * dipertahankan apa adanya utk data yg sudah 'disetujui' scr default).
     *
     * @param  array<string, array<string, mixed>>  $perKuartal
     */
    private function seedCapaianFase2(KpiIndividu $kpi, int $periode, array $perKuartal): void
    {
        foreach ($perKuartal as $kuartal => $d) {
            KpiCapaianKuartal::updateOrCreate(
                ['kpi_individu_id' => $kpi->id, 'kuartal' => $kuartal, 'tahun' => $periode],
                [
                    'persentase_capaian' => $d['persentase'] ?? null,
                    'klaim_skor' => $d['klaim_skor'] ?? null,
                    'status_penilaian' => $d['status'],
                    'skor_final' => $d['skor_final'] ?? null,
                    'dinilai_oleh' => $d['dinilai_oleh'] ?? null,
                    'disetujui_oleh' => $d['disetujui_oleh'] ?? null,
                    'catatan_pengembalian' => $d['catatan_pengembalian'] ?? null,
                    'dikembalikan_oleh' => $d['dikembalikan_oleh'] ?? null,
                    'catatan_karyawan' => $d['catatan_karyawan'] ?? null,
                    'tanggal_upload' => now(),
                    'diupload_oleh' => $kpi->karyawan_id,
                ]
            );
        }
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
