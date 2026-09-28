<?php

namespace App\Console\Commands;

use App\Models\AtasanKaryawan;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Isi atasan_karyawan dari hasil crosscheck manual bagan Struktur & Personil PT Petrosida
 * Gresik (foto per departemen + SK Struktur Organisasi), divalidasi baris-per-baris via
 * scratchpad/crosscheck-atasan.xlsx. Setiap orang di sini insert 1 baris (karyawan -> atasan1
 * langsung), dan atasan1 itu sendiri (kalau belum punya baris periode ini) juga di-insert
 * dengan atasan_nik = atasan2 -- sesuai desain tabel atasan_karyawan yang flat, 1 atasan
 * langsung per baris (lihat komentar migration create_atasan_karyawan_table).
 */
class ImportAtasanCrosscheck extends Command
{
    protected $signature = 'atasan:import-crosscheck
        {--dry-run : Tampilkan ringkasan tanpa menyimpan apa pun}
        {--replace : Hapus dulu baris atasan_karyawan periode ini sebelum insert (data lama sudah di-backup manual)}';

    protected $description = 'Isi atasan_karyawan dari data crosscheck-atasan.xlsx yang sudah divalidasi manual';

    /** [karyawan_nik, atasan1_nik, atasan2_nik|null] per orang. */
    private const PAIRS = [
        ['karyawan_nik' => '2115300', 'atasan1_nik' => 'T484823', 'atasan2_nik' => 'T434800'], // 1. Satuan Pengawas Internal | SVP Satuan Pengawas Internal | Erfan S. L.
        ['karyawan_nik' => 'TP03196', 'atasan1_nik' => '2115300', 'atasan2_nik' => 'T434800'], // 1. Satuan Pengawas Internal | Staf Satuan Pengawas Internal | Didik Sudaryono
        ['karyawan_nik' => 'TP11225', 'atasan1_nik' => '2115300', 'atasan2_nik' => 'T434800'], // 1. Satuan Pengawas Internal | Staf Satuan Pengawas Internal | Ika Siswati
        ['karyawan_nik' => 'TP18367', 'atasan1_nik' => '2115300', 'atasan2_nik' => 'T434800'], // 1. Satuan Pengawas Internal | Staf Satuan Pengawas Internal | Pudika A.
        ['karyawan_nik' => 'TP19411', 'atasan1_nik' => '2115300', 'atasan2_nik' => 'T434800'], // 1. Satuan Pengawas Internal | Staf Satuan Pengawas Internal | Mufidatul F.
        ['karyawan_nik' => 'TP12242', 'atasan1_nik' => '2115300', 'atasan2_nik' => 'T434800'], // 1. Satuan Pengawas Internal | Staf Satuan Pengawas Internal | Anno S. Al M.
        ['karyawan_nik' => '2125364', 'atasan1_nik' => 'T484823', 'atasan2_nik' => 'T434800'], // 2. Administrasi Keuangan | SVP Administrasi Keuangan | A. Prihasatya G.
        ['karyawan_nik' => 'TP94176', 'atasan1_nik' => '2125364', 'atasan2_nik' => 'T484823'], // 2. Administrasi Keuangan | VP Akuntansi & Anggaran | Supriyanto
        ['karyawan_nik' => 'TP12238', 'atasan1_nik' => '2125364', 'atasan2_nik' => 'T484823'], // 2. Administrasi Keuangan | VP Keuangan | Yunita Ekan Z.
        ['karyawan_nik' => 'TP11223', 'atasan1_nik' => '2125364', 'atasan2_nik' => 'T484823'], // 2. Administrasi Keuangan | VP Evaluasi Strategik & Big Data | Christya Adi K.
        ['karyawan_nik' => 'TP13260', 'atasan1_nik' => 'TP94176', 'atasan2_nik' => '2125364'], // 2. Administrasi Keuangan | Staf Akuntansi | Deni Herminawan
        ['karyawan_nik' => 'TP16339', 'atasan1_nik' => 'TP94176', 'atasan2_nik' => '2125364'], // 2. Administrasi Keuangan | Staf Akuntansi | Hendra Tri W.
        ['karyawan_nik' => 'TP19408', 'atasan1_nik' => 'TP94176', 'atasan2_nik' => '2125364'], // 2. Administrasi Keuangan | Staf Anggaran & Pelaporan | Wini Intricia
        ['karyawan_nik' => 'TP16338', 'atasan1_nik' => 'TP12238', 'atasan2_nik' => '2125364'], // 2. Administrasi Keuangan | Staf Perbendaharaan | I Modji Ibcohan A.
        ['karyawan_nik' => 'TP19421', 'atasan1_nik' => 'TP12238', 'atasan2_nik' => '2125364'], // 2. Administrasi Keuangan | Staf Perbendaharaan | Rizal Fanny Z.
        ['karyawan_nik' => 'TP16323', 'atasan1_nik' => 'TP12238', 'atasan2_nik' => '2125364'], // 2. Administrasi Keuangan | Staf Pemula Pajak & Asuransi | Buyung Johan A.
        ['karyawan_nik' => 'TP19423', 'atasan1_nik' => 'TP11223', 'atasan2_nik' => '2125364'], // 2. Administrasi Keuangan | Staf Pemula Evaluasi Strategik & Big Data | Bambang Irawan
        ['karyawan_nik' => 'TP13247', 'atasan1_nik' => 'TP11223', 'atasan2_nik' => '2125364'], // 2. Administrasi Keuangan | Staf Teknologi Informasi | Galih Perhaci
        ['karyawan_nik' => 'TP03195', 'atasan1_nik' => 'T484823', 'atasan2_nik' => 'T434800'], // 3. Sumber Daya Manusia & Tata Kelola | SVP Sumber Daya Manusia & Tata Kelola | Ahmad Agung S.
        ['karyawan_nik' => 'TP15295', 'atasan1_nik' => 'TP03195', 'atasan2_nik' => 'T484823'], // 3. Sumber Daya Manusia & Tata Kelola | VP Sumber Daya Manusia & Umum | Nurina Listya M.
        ['karyawan_nik' => 'TP13253', 'atasan1_nik' => 'TP03195', 'atasan2_nik' => 'T484823'], // 3. Sumber Daya Manusia & Tata Kelola | VP Hukum & Tata Kelola | Septyan Andy W.
        ['karyawan_nik' => 'TP14262', 'atasan1_nik' => 'TP15295', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Operasional Sumber Daya Manusia | Novitri P.
        ['karyawan_nik' => 'TP16326', 'atasan1_nik' => 'TP15295', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Operasional Sumber Daya Manusia | Dinar Nabillah G.
        ['karyawan_nik' => 'TP19417', 'atasan1_nik' => 'TP15295', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Manajemen & Pengembangan SDM | Boys Dwinugroho
        ['karyawan_nik' => 'TP13254', 'atasan1_nik' => 'TP15295', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Manajemen & Pengembangan SDM | Bagus Yulianto
        ['karyawan_nik' => 'TP17344', 'atasan1_nik' => 'TP15295', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Pelayanan Umum | Esha Satya S.
        ['karyawan_nik' => 'TP11227', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Hukum, Kesekretariatan, & Komunikasi Korporat | Rahma Tiara Hakim
        ['karyawan_nik' => 'TP16341', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Hukum, Kesekretariatan, & Komunikasi Korporat | Roxy Aditya Pradima
        ['karyawan_nik' => 'TP19454', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Hukum, Kesekretariatan, & Komunikasi Korporat | Dyah Ayu Putri T. D.
        ['karyawan_nik' => 'TP18366', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Hukum, Kesekretariatan, & Komunikasi Korporat | Layatul Aisyah
        ['karyawan_nik' => 'TP13257', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Hukum, Kesekretariatan, & Komunikasi Korporat | Kia Febriyati S.
        ['karyawan_nik' => 'TP16315', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Kepatuhan & Manajemen Risiko | Sarah Saqinah
        ['karyawan_nik' => 'TP18355', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Kepatuhan & Manajemen Risiko | Sholihah Isnaini
        ['karyawan_nik' => 'TP16340', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Kepatuhan & Manajemen Risiko | Siti Khalimah
        ['karyawan_nik' => 'TP95178', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Kepala Satuan Pengamanan | Zaki Ghofron
        ['karyawan_nik' => 'TP19430', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Kepala Satuan Pengamanan | Anton Suharno
        ['karyawan_nik' => 'TP19450', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Kepala Satuan Pengamanan | Ali Tafaludin
        ['karyawan_nik' => 'TP19431', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Kepala Satuan Pengamanan | Awaludin Darmawan
        ['karyawan_nik' => 'TP18378', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Kepala Satuan Pengamanan | M. Navilu Alifin
        ['karyawan_nik' => 'TP13252', 'atasan1_nik' => 'TP13253', 'atasan2_nik' => 'TP03195'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Perwakilan Jakarta | Yunini Pratiwi F.
        ['karyawan_nik' => 'TP09216', 'atasan1_nik' => 'TP03195', 'atasan2_nik' => 'T484823'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Departemen | Pensiun B.
        ['karyawan_nik' => 'TP18392', 'atasan1_nik' => 'TP03195', 'atasan2_nik' => 'T484823'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Departemen | A. Dimas Hamdayu
        ['karyawan_nik' => 'TP18356', 'atasan1_nik' => 'TP03195', 'atasan2_nik' => 'T484823'], // 3. Sumber Daya Manusia & Tata Kelola | Staf Departemen | Rachmad Dwi A.
        ['karyawan_nik' => 'TP97187', 'atasan1_nik' => 'T484823', 'atasan2_nik' => 'T434800'], // 4. Rantai Pasok | SVP Rantai Pasok | Sri Sugiarti
        ['karyawan_nik' => 'TP12235', 'atasan1_nik' => 'TP97187', 'atasan2_nik' => 'T484823'], // 4. Rantai Pasok | VP Pengadaan | Sri Winarni
        ['karyawan_nik' => 'TP14278', 'atasan1_nik' => 'TP97187', 'atasan2_nik' => 'T484823'], // 4. Rantai Pasok | VP Inbound Logistik | Bahrul Ulum
        ['karyawan_nik' => 'TP09215', 'atasan1_nik' => 'TP97187', 'atasan2_nik' => 'T484823'], // 4. Rantai Pasok | VP Outbound Logistik | Haryanto
        ['karyawan_nik' => 'TP13245', 'atasan1_nik' => 'TP12235', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Pengadaan Dalam Negeri | Santri E.
        ['karyawan_nik' => 'TP15285', 'atasan1_nik' => 'TP12235', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Pengadaan Dalam Negeri | Zhota Nur D.
        ['karyawan_nik' => 'TP19419', 'atasan1_nik' => 'TP12235', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Pengadaan Dalam Negeri | Widiawati R. S.
        ['karyawan_nik' => 'TP14267', 'atasan1_nik' => 'TP12235', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Pengadaan Luar Negeri | Rosintya
        ['karyawan_nik' => 'TP12236', 'atasan1_nik' => 'TP12235', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Pengadaan Luar Negeri | Bayu N.
        ['karyawan_nik' => 'TP13248', 'atasan1_nik' => 'TP12235', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Pengadaan Jasa | Dyah A.
        ['karyawan_nik' => 'TP18364', 'atasan1_nik' => 'TP12235', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Pengadaan Jasa | Widyaning M.
        ['karyawan_nik' => 'TP18368', 'atasan1_nik' => 'TP12235', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Perencanaan Pengendalian Pengadaan | M. Rizki A.
        ['karyawan_nik' => 'TP11219', 'atasan1_nik' => 'TP14278', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Gudang Bahan Baku | Has Nugraha
        ['karyawan_nik' => 'TP15289', 'atasan1_nik' => 'TP14278', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Gudang Bahan Baku | Fariz Akbihani
        ['karyawan_nik' => 'TP18384', 'atasan1_nik' => 'TP14278', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Gudang Bahan Baku | Laum
        ['karyawan_nik' => 'TP19427', 'atasan1_nik' => 'TP14278', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Gudang Bahan Baku | Dwi A.
        ['karyawan_nik' => 'TP16325', 'atasan1_nik' => 'TP09215', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Gudang Produk | Bayingra M.
        ['karyawan_nik' => 'TP16342', 'atasan1_nik' => 'TP09215', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Gudang Produk | Abdul Wahid F.
        ['karyawan_nik' => 'TP19429', 'atasan1_nik' => 'TP09215', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Gudang Produk | Citra Nanda
        ['karyawan_nik' => 'TP14274', 'atasan1_nik' => 'TP09215', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Gudang Produk | Febri Dwi L.
        ['karyawan_nik' => 'TP97192', 'atasan1_nik' => 'TP09215', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Distribusi Produk | M. Zainal A.
        ['karyawan_nik' => 'TP19401', 'atasan1_nik' => 'TP09215', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Distribusi Produk | Alfido P.
        ['karyawan_nik' => 'TP18353', 'atasan1_nik' => 'TP09215', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Distribusi Produk | Anisa K.
        ['karyawan_nik' => 'TP15308', 'atasan1_nik' => 'TP09215', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Distribusi Produk | Dimyati A.
        ['karyawan_nik' => 'TK25307', 'atasan1_nik' => 'TP09215', 'atasan2_nik' => 'TP97187'], // 4. Rantai Pasok | Staf Distribusi Produk | Dani Dea P.
        ['karyawan_nik' => '2166527', 'atasan1_nik' => '2115308', 'atasan2_nik' => 'T434800'], // 5. Komersial | SVP Komersial | Robby A. S.
        ['karyawan_nik' => 'TP11222', 'atasan1_nik' => '2166527', 'atasan2_nik' => '2115308'], // 5. Komersial | VP Penjualan Wilayah I | Purwo B.
        ['karyawan_nik' => 'TP11232', 'atasan1_nik' => '2166527', 'atasan2_nik' => '2115308'], // 5. Komersial | VP Penjualan Wilayah II | Teten A.
        ['karyawan_nik' => 'TP11218', 'atasan1_nik' => '2166527', 'atasan2_nik' => '2115308'], // 5. Komersial | VP Perencanaan Penjualan & Korporasi | Tomi P.
        ['karyawan_nik' => 'TP07203', 'atasan1_nik' => '2166527', 'atasan2_nik' => '2115308'], // 5. Komersial | Staf Departemen | Ichwan D. P.
        ['karyawan_nik' => 'TP07211', 'atasan1_nik' => '2166527', 'atasan2_nik' => '2115308'], // 5. Komersial | Staf Departemen | Gilbryd W. B.
        ['karyawan_nik' => 'TP97188', 'atasan1_nik' => '2166527', 'atasan2_nik' => '2115308'], // 5. Komersial | Staf Departemen | Eddy K.
        ['karyawan_nik' => 'TP15306', 'atasan1_nik' => 'TP11222', 'atasan2_nik' => '2166527'], // 5. Komersial | Area Manager Jawa Timur & Bali | Anas Afandi
        ['karyawan_nik' => 'TP18374', 'atasan1_nik' => 'TP15306', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Timur I-V | Oktavian W.
        ['karyawan_nik' => 'TP19443', 'atasan1_nik' => 'TP15306', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Timur I-V | M. Junaidi A.
        ['karyawan_nik' => 'TP19452', 'atasan1_nik' => 'TP15306', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Timur I-V | Debby Ariya G.
        ['karyawan_nik' => 'TP14279', 'atasan1_nik' => 'TP15306', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Timur I-V | Aminuddin
        ['karyawan_nik' => 'TP12239', 'atasan1_nik' => 'TP11222', 'atasan2_nik' => '2166527'], // 5. Komersial | Area Manager Jawa Tengah & DIY | Muammar As'adi
        ['karyawan_nik' => 'TP26462', 'atasan1_nik' => 'TP12239', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Tengah I-V | Vendy R.
        ['karyawan_nik' => 'TP16312', 'atasan1_nik' => 'TP12239', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Tengah I-V | Dedy Eka S.
        ['karyawan_nik' => 'TP14276', 'atasan1_nik' => 'TP12239', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Tengah I-V | Solachuddin
        ['karyawan_nik' => 'TP16318', 'atasan1_nik' => 'TP12239', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Tengah I-V | Ahmad Irsyad
        ['karyawan_nik' => 'TP20458', 'atasan1_nik' => 'TP12239', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Tengah I-V | Heri Ismar S.
        ['karyawan_nik' => 'TP15307', 'atasan1_nik' => 'TP11222', 'atasan2_nik' => '2166527'], // 5. Komersial | Area Manager Jawa Barat | Bahrudin
        ['karyawan_nik' => 'TP20456', 'atasan1_nik' => 'TP15307', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Barat I-IV | Widiar Putu P.
        ['karyawan_nik' => 'TP14273', 'atasan1_nik' => 'TP15307', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Barat I-IV | Bambang Basuki
        ['karyawan_nik' => 'TP19410', 'atasan1_nik' => 'TP15307', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Jawa Barat I-IV | Safrizal Dicy P.
        ['karyawan_nik' => 'TP07210', 'atasan1_nik' => 'TP11222', 'atasan2_nik' => '2166527'], // 5. Komersial | Area Manager Sulawesi Selatan, Barat & Tenggara | Sulityo W.
        ['karyawan_nik' => 'TP26463', 'atasan1_nik' => 'TP07210', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Sulawesi Sel./Barat/Tenggara | Mas Tanjung P.
        ['karyawan_nik' => 'TP15296', 'atasan1_nik' => 'TP07210', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Sulawesi Sel./Barat/Tenggara | Dhika F. R.
        ['karyawan_nik' => 'TP19434', 'atasan1_nik' => 'TP07210', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Sulawesi Sel./Barat/Tenggara | David Marida
        ['karyawan_nik' => 'TP15288', 'atasan1_nik' => 'TP11222', 'atasan2_nik' => '2166527'], // 5. Komersial | Area Manager Sulawesi Utara, Tengah & Gorontalo | M. Wasis H.
        ['karyawan_nik' => 'TP19404', 'atasan1_nik' => 'TP15288', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Sulut/Gorontalo/Sulteng/Maluku & Papua | Rian Bakhtiar
        ['karyawan_nik' => 'TP15294', 'atasan1_nik' => 'TP11222', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Pendukung/Administrasi Penjualan Wilayah I | Tiwit Yogi H.
        ['karyawan_nik' => 'TP19398', 'atasan1_nik' => 'TP11222', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Pendukung/Administrasi Penjualan Wilayah I | Susilowati
        ['karyawan_nik' => 'TP19405', 'atasan1_nik' => 'TP11232', 'atasan2_nik' => '2166527'], // 5. Komersial | Area Manager Sumatera Utara & Aceh | S. Herlambang
        ['karyawan_nik' => 'TP25460', 'atasan1_nik' => 'TP19405', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Sumatera Utara I-II, Aceh | S davit S.
        ['karyawan_nik' => 'TP16343', 'atasan1_nik' => 'TP19405', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Sumatera Utara I-II, Aceh | Wahyu N.
        ['karyawan_nik' => 'TP11234', 'atasan1_nik' => 'TP11232', 'atasan2_nik' => '2166527'], // 5. Komersial | Area Manager Sumatera Barat & Riau | Candra Wahyu
        ['karyawan_nik' => 'TP16334', 'atasan1_nik' => 'TP11234', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Sumbar I-II, Riau | Zulpan I.
        ['karyawan_nik' => 'TP13243', 'atasan1_nik' => 'TP11232', 'atasan2_nik' => '2166527'], // 5. Komersial | Area Manager Sumatera Selatan, Jambi & Bengkulu | Dwi S. Rangkuti
        ['karyawan_nik' => 'TP19453', 'atasan1_nik' => 'TP11232', 'atasan2_nik' => '2166527'], // 5. Komersial | Area Manager Lampung | R. Mirza A.
        ['karyawan_nik' => 'TP17349', 'atasan1_nik' => 'TP19453', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager Lampung I-II | Andi Purnomo
        ['karyawan_nik' => 'TP18395', 'atasan1_nik' => 'TP11232', 'atasan2_nik' => '2166527'], // 5. Komersial | Area Manager Kalimantan | M. Taufiqur R.
        ['karyawan_nik' => 'TP16335', 'atasan1_nik' => 'TP11232', 'atasan2_nik' => '2166527'], // 5. Komersial | Area Manager NTB & NTT | Moh. Sohib
        ['karyawan_nik' => 'TP15303', 'atasan1_nik' => 'TP16335', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager NTB, NTT | Tio Ibnu P.
        ['karyawan_nik' => 'TP15299', 'atasan1_nik' => 'TP16335', 'atasan2_nik' => '2166527'], // 5. Komersial | Asisten Area Manager NTB, NTT | Fahmi Aprilian
        ['karyawan_nik' => 'TP25461', 'atasan1_nik' => 'TP11232', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Pendukung Penjualan Wilayah II | Slamet H.
        ['karyawan_nik' => 'TP16333', 'atasan1_nik' => 'TP11232', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Administrasi Penjualan Wilayah II | Adriani K.
        ['karyawan_nik' => 'TP18377', 'atasan1_nik' => 'TP11232', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Administrasi Penjualan Wilayah II | Faradila Z.
        ['karyawan_nik' => 'TP11221', 'atasan1_nik' => 'TP11218', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Penjualan Korporasi & Jasa | Wajiran
        ['karyawan_nik' => 'TP16331', 'atasan1_nik' => 'TP11218', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Penjualan Korporasi & Jasa | Nabilla S. J.
        ['karyawan_nik' => 'TP18393', 'atasan1_nik' => 'TP11218', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Penjualan Korporasi & Jasa | Yoga Budi K.
        ['karyawan_nik' => 'TP16321', 'atasan1_nik' => 'TP11218', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Penjualan Bahan Kimia & Ekspor | Rio Marta S.
        ['karyawan_nik' => 'TP15292', 'atasan1_nik' => 'TP11218', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Penjualan Bahan Kimia & Ekspor | Bayu Y. W.
        ['karyawan_nik' => 'TP18386', 'atasan1_nik' => 'TP11218', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Penjualan Bahan Kimia & Ekspor | Arvin L.
        ['karyawan_nik' => 'TP19399', 'atasan1_nik' => 'TP11218', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Perencanaan & Pengendalian Penjualan | Rizki Tika
        ['karyawan_nik' => 'TP15286', 'atasan1_nik' => 'TP11218', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Perencanaan & Pengendalian Penjualan | Rudi S.
        ['karyawan_nik' => 'TP18352', 'atasan1_nik' => 'TP11218', 'atasan2_nik' => '2166527'], // 5. Komersial | Staf Perencanaan & Pengendalian Penjualan | Yaziqul H.
        ['karyawan_nik' => 'TP18350', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Pengendalian Piutang | Zulvia An N. (tidak ada VP -> langsung SVP)
        ['karyawan_nik' => 'TP15282', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Pengendalian Piutang | Syarif A.
        ['karyawan_nik' => 'TP18351', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Penagihan Piutang | Putri Ariefa
        ['karyawan_nik' => 'TP19396', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Penagihan Piutang | Ratna F. R.
        ['karyawan_nik' => 'TP16332', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Penagihan Piutang | M. Nur Fathoni
        ['karyawan_nik' => 'TP19432', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Penagihan Piutang | M. Nur Kholis
        ['karyawan_nik' => 'TP97191', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Penagihan Piutang | Oedy S.
        ['karyawan_nik' => 'TP20459', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Penagihan Piutang | Reingga M.
        ['karyawan_nik' => 'TP19402', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Strategi Pemasaran | Tanhia K.
        ['karyawan_nik' => 'TP11233', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Branding & Layanan Pelanggan | Sumar W.
        ['karyawan_nik' => 'TP14261', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Branding & Layanan Pelanggan | Eko W.
        ['karyawan_nik' => 'TP17345', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Branding & Layanan Pelanggan | Dwipa R.
        ['karyawan_nik' => 'TP14272', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Branding & Layanan Pelanggan | Iis Ernawati
        ['karyawan_nik' => 'TP15291', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Branding & Layanan Pelanggan | Anis F
        ['karyawan_nik' => 'TP19416', 'atasan1_nik' => '2166527', 'atasan2_nik' => null], // 5. Komersial | Staf Branding & Layanan Pelanggan | Anjustiah W H.
        ['karyawan_nik' => 'TP07207', 'atasan1_nik' => '2115308', 'atasan2_nik' => 'T434800'], // 6. Produksi | SVP Produksi | A. Bholeh A.
        ['karyawan_nik' => 'TP14269', 'atasan1_nik' => 'TP07207', 'atasan2_nik' => '2115308'], // 6. Produksi | VP Operasional Produksi | Wirawan S.
        ['karyawan_nik' => 'TP97190', 'atasan1_nik' => 'TP07207', 'atasan2_nik' => '2115308'], // 6. Produksi | VP Pemeliharaan & K3LH | Merwin H.
        ['karyawan_nik' => 'TP07208', 'atasan1_nik' => 'TP07207', 'atasan2_nik' => '2115308'], // 6. Produksi | VP Perencanaan & Pengendalian Operasional | A. Sofyan A.
        ['karyawan_nik' => 'TP13249', 'atasan1_nik' => 'TP14269', 'atasan2_nik' => 'TP07207'], // 6. Produksi | AVP Pabrik I | A. Novriyudin A.
        ['karyawan_nik' => 'TP95180', 'atasan1_nik' => 'TP14269', 'atasan2_nik' => 'TP07207'], // 6. Produksi | AVP Pabrik II | Anzy P.
        ['karyawan_nik' => 'TP18359', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Pengawas Operasi Pabrik I | Mahsun A.
        ['karyawan_nik' => 'TP19406', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Pengawas Operasi Pabrik I | Naufal D.
        ['karyawan_nik' => 'TP18385', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Pengawas Operasi Pabrik I | Zicky A. (Dicky Agriawan W.)
        ['karyawan_nik' => 'TP18391', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Pengawas Operasi Pabrik I | M. Febri S.
        ['karyawan_nik' => 'TP13256', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Johan Dwinata
        ['karyawan_nik' => 'TP14266', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Muhammad Chizbulloh
        ['karyawan_nik' => 'TP15281', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Arif Rochman
        ['karyawan_nik' => 'TP15298', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Kholid Mawardi
        ['karyawan_nik' => 'TP15302', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Sulaiman
        ['karyawan_nik' => 'TP16311', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Ladi Wibowo
        ['karyawan_nik' => 'TP16316', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Sabta Ikhwana
        ['karyawan_nik' => 'TP16317', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Mochamad Ali Mustofa
        ['karyawan_nik' => 'TP16337', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Mas Bukhin
        ['karyawan_nik' => 'TP19435', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Edi Purnomo
        ['karyawan_nik' => 'TP19437', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Abdul Rozak
        ['karyawan_nik' => 'TP19439', 'atasan1_nik' => 'TP13249', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik I | Ginanjar Arianto
        ['karyawan_nik' => 'TP14277', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Pengawas Operasi Pabrik II | M. Jamal
        ['karyawan_nik' => 'TP14280', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Pengawas Operasi Pabrik II | Aditya M.
        ['karyawan_nik' => 'TP13255', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Pengawas Operasi Pabrik II | Tova A.
        ['karyawan_nik' => 'TP14268', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | Daryan F.
        ['karyawan_nik' => 'TP18361', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | Alrin F.
        ['karyawan_nik' => 'TP18376', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | Jaka Sandra
        ['karyawan_nik' => 'TP18381', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | Mochi Aris
        ['karyawan_nik' => 'TP18388', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | Arif Budi A.
        ['karyawan_nik' => 'TP19440', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | Birqi Abu A.
        ['karyawan_nik' => 'TP19448', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | M. Nur Hasan
        ['karyawan_nik' => 'TP19449', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | Aqib QA
        ['karyawan_nik' => 'TP19451', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | Ali Wafa
        ['karyawan_nik' => 'TP19446', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | Rendy R. Z.
        ['karyawan_nik' => 'TP16330', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | Very
        ['karyawan_nik' => 'TP20457', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Pabrik II | Ricky Togu
        ['karyawan_nik' => 'TP18360', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Daerah | M. Muchiddin
        ['karyawan_nik' => 'TP19438', 'atasan1_nik' => 'TP95180', 'atasan2_nik' => 'TP14269'], // 6. Produksi | Staf Produksi Daerah | Bayu S.
        ['karyawan_nik' => 'TP14265', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Enginering | Rizal B.
        ['karyawan_nik' => 'TP13259', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Perbaikan & Pemeliharaan | Farida Alma A.
        ['karyawan_nik' => 'TP16319', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Perbaikan & Pemeliharaan | Yudonoti E.
        ['karyawan_nik' => 'TP18362', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Perbaikan & Pemeliharaan | Wendi Duma D.
        ['karyawan_nik' => 'TP18363', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Perbaikan & Pemeliharaan | Naufal A.
        ['karyawan_nik' => 'TP18394', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Perbaikan & Pemeliharaan | Rizky F.
        ['karyawan_nik' => 'TP19441', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Perbaikan & Pemeliharaan | Rizaly M. (Ridlaly Mukhlis)
        ['karyawan_nik' => 'TP18382', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Inspeksi Teknik | Fahri Dwi N.
        ['karyawan_nik' => 'TP15284', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Inspeksi Teknik | Achtiya F.
        ['karyawan_nik' => 'TP12237', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf K3LH | Iwan Tirta
        ['karyawan_nik' => 'TP14271', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf K3LH | Noventy N.
        ['karyawan_nik' => 'TP18358', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf K3LH | Sheila P.
        ['karyawan_nik' => 'TP18375', 'atasan1_nik' => 'TP97190', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf K3LH | Apyudin
        ['karyawan_nik' => 'TP18369', 'atasan1_nik' => 'TP07208', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Perencanaan & Pengendalian Produksi | M. Rizal A.
        ['karyawan_nik' => 'TP19424', 'atasan1_nik' => 'TP07208', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Perencanaan & Pengendalian Produksi | Andiana C. R.
        ['karyawan_nik' => 'TP15300', 'atasan1_nik' => 'TP07208', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Perencanaan & Pengendalian Produksi | M. Yusuf
        ['karyawan_nik' => 'TP15304', 'atasan1_nik' => 'TP07208', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Perencanaan & Pengendalian Produksi | Z. Syahroni
        ['karyawan_nik' => 'TP11226', 'atasan1_nik' => 'TP07208', 'atasan2_nik' => 'TP07207'], // 6. Produksi | Staf Administrasi Operasional | Dewi Arti S.
        ['karyawan_nik' => 'TP07212', 'atasan1_nik' => '2115308', 'atasan2_nik' => 'T434800'], // 7. Riset & Pengembangan | SVP Riset & Pengembangan | Agus Tamam M.
        ['karyawan_nik' => 'TP13250', 'atasan1_nik' => 'TP07212', 'atasan2_nik' => '2115308'], // 7. Riset & Pengembangan | VP Riset & Pengendalian Kualitas | Teguh A.
        ['karyawan_nik' => 'TP07206', 'atasan1_nik' => 'TP07212', 'atasan2_nik' => '2115308'], // 7. Riset & Pengembangan | VP Pengembangan & Perijinan Produk | Kharis H.
        ['karyawan_nik' => 'TP10217', 'atasan1_nik' => 'TP07212', 'atasan2_nik' => '2115308'], // 7. Riset & Pengembangan | Staf Departemen | Fajar S.
        ['karyawan_nik' => 'TP11220', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Laboratorium Riset | Endah S.
        ['karyawan_nik' => 'TP16327', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Laboratorium Riset | Yanuri C.
        ['karyawan_nik' => 'TP16328', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Laboratorium Riset | Titiyah
        ['karyawan_nik' => 'TP19414', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Laboratorium Riset | Citra Putri
        ['karyawan_nik' => 'TP14263', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Pengendalian Kualitas Bahan Baku & Bahan Penolong | Sevriya A.
        ['karyawan_nik' => 'TP18380', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Pengendalian Kualitas Bahan Baku & Bahan Penolong | Dian Wahyu P.
        ['karyawan_nik' => 'TP19433', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Pengendalian Kualitas Bahan Baku & Bahan Penolong | Kiki Alfrida
        ['karyawan_nik' => 'TP18357', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Pengendalian Kualitas Bahan Baku & Bahan Penolong | Husnul Yaqin
        ['karyawan_nik' => 'TP14270', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Pengendalian Kualitas Kemasan & Produk Jadi | Firmanta M.
        ['karyawan_nik' => 'TP15301', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Pengendalian Kualitas Kemasan & Produk Jadi | R. Gustaf P.
        ['karyawan_nik' => 'TP18379', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Pengendalian Kualitas Kemasan & Produk Jadi | Dimas T.
        ['karyawan_nik' => 'TP19442', 'atasan1_nik' => 'TP13250', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Pengendalian Kualitas Kemasan & Produk Jadi | Hengky T.
        ['karyawan_nik' => 'TP19418', 'atasan1_nik' => 'TP07206', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Perencanaan & Pengembangan Produk | Agung W.
        ['karyawan_nik' => 'TP15310', 'atasan1_nik' => 'TP07206', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Perencanaan & Pengembangan Produk | Heri Hendro S.
        ['karyawan_nik' => 'TP18373', 'atasan1_nik' => 'TP07206', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Perencanaan & Pengembangan Produk | Lota Dara
        ['karyawan_nik' => 'TP19412', 'atasan1_nik' => 'TP07206', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Perencanaan & Pengembangan Produk | Wimala H.
        ['karyawan_nik' => 'TP16336', 'atasan1_nik' => 'TP07206', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Pengujian Produk | Mas Fadil
        ['karyawan_nik' => 'TP19403', 'atasan1_nik' => 'TP07206', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Pengujian Produk | Gema Sekar
        ['karyawan_nik' => 'TP14264', 'atasan1_nik' => 'TP07206', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Desain & Perijinan Produk | Denny M.
        ['karyawan_nik' => 'TP19444', 'atasan1_nik' => 'TP07206', 'atasan2_nik' => 'TP07212'], // 7. Riset & Pengembangan | Staf Desain & Perijinan Produk | Wafiqul W.
        ['karyawan_nik' => 'TP97186', 'atasan1_nik' => '2115308', 'atasan2_nik' => 'T434800'], // 8. SPM Penagihan Piutang Macet | SPM Penagihan Piutang Macet | Netti Y.
        ['karyawan_nik' => 'TP11224', 'atasan1_nik' => 'TP97186', 'atasan2_nik' => '2115308'], // 8. SPM Penagihan Piutang Macet | Staf Penagihan Piutang Macet | Dodik Eko H.
        ['karyawan_nik' => 'TP13246', 'atasan1_nik' => 'TP97186', 'atasan2_nik' => '2115308'], // 8. SPM Penagihan Piutang Macet | Staf Penagihan Piutang Macet | Sindy C.
        ['karyawan_nik' => 'TP13258', 'atasan1_nik' => 'TP97186', 'atasan2_nik' => '2115308'], // 8. SPM Penagihan Piutang Macet | Staf Penagihan Piutang Macet | Adityo B.
        ['karyawan_nik' => 'TP15283', 'atasan1_nik' => 'TP97186', 'atasan2_nik' => '2115308'], // 8. SPM Penagihan Piutang Macet | Staf Penagihan Piutang Macet | Nurina N.
        ['karyawan_nik' => 'TP18372', 'atasan1_nik' => 'TP97186', 'atasan2_nik' => '2115308'], // 8. SPM Penagihan Piutang Macet | Staf Penagihan Piutang Macet | Muchsin A.
        ['karyawan_nik' => 'TP03198', 'atasan1_nik' => 'T434800', 'atasan2_nik' => null], // 9. DPB PT Yasida Makmur Abadi | Guntur S.
        ['karyawan_nik' => 'TP17348', 'atasan1_nik' => 'T434800', 'atasan2_nik' => null], // 9. DPB PT Yasida Makmur Abadi | Ganda P.
    ];

    public function handle(): int
    {
        $periode = (int) Setting::get('periode_aktif', (string) now()->year);
        $replace = (bool) $this->option('replace');

        // karyawan_nik => atasan_nik, deduped (an atasan1 that is itself someone's karyawan
        // gets its own row from atasan2 too -- the same nik must not appear twice).
        $rowsByKaryawan = [];

        foreach (self::PAIRS as $p) {
            $rowsByKaryawan[$p['karyawan_nik']] = $p['atasan1_nik'];
            if ($p['atasan2_nik'] !== null && ! isset($rowsByKaryawan[$p['atasan1_nik']])) {
                $rowsByKaryawan[$p['atasan1_nik']] = $p['atasan2_nik'];
            }
        }

        $sudahAda = AtasanKaryawan::where('periode', $periode)->pluck('karyawan_nik')->flip();

        $baris = [];
        foreach ($rowsByKaryawan as $karyawanNik => $atasanNik) {
            if (! $replace && isset($sudahAda[$karyawanNik])) {
                continue; // sudah ada assignment periode ini, tidak ditimpa
            }
            $baris[] = ['atasan_nik' => $atasanNik, 'karyawan_nik' => $karyawanNik, 'periode' => $periode];
        }

        if ($replace) {
            $existingCount = AtasanKaryawan::where('periode', $periode)->count();
            $this->info($existingCount.' baris lama periode '.$periode.' akan dihapus, diganti '.count($baris).' baris hasil crosscheck.');
        } else {
            $this->info(count($baris).' baris atasan_karyawan akan ditambahkan utk periode '.$periode.'.');
        }

        if ($this->option('dry-run')) {
            $this->info('Dry run selesai, tidak ada yang disimpan.');

            return self::SUCCESS;
        }

        if ($baris === [] && ! $replace) {
            $this->info('Tidak ada baris baru untuk disimpan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($baris, $replace, $periode) {
            if ($replace) {
                AtasanKaryawan::where('periode', $periode)->delete();
            }
            foreach (array_chunk($baris, 500) as $chunk) {
                AtasanKaryawan::insert($chunk);
            }
        });

        $this->info('Selesai: '.count($baris).' baris atasan_karyawan tersimpan.');

        return self::SUCCESS;
    }
}
