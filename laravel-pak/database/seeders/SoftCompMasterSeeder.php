<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\JawabanSoftComp;
use App\Models\SoalSoftComp;
use App\Models\StandarSoftComp;
use App\Models\TipeSoftComp;
use Illuminate\Database\Seeder;

/**
 * Data ASLI 21 soal Soft Competency (KKJ) produksi, diambil dari db_nilai_data.sql
 * (dump phpMyAdmin tabel `tipe`/`soal`/`jawaban`) -- BUKAN lagi dummy. Menggantikan
 * seeder dummy 5-soal sebelumnya begitu database produksi asli diberikan.
 *
 * Skala jawaban terverifikasi 6 opsi bobot 0-5 (bukan 4 opsi 1-4 seperti dummy lama):
 * SELECT idsoal, COUNT(*) FROM jawaban GROUP BY idsoal -- seluruh 21 soal punya
 * tepat 6 baris jawaban, MIN(bobot)=0, MAX(bobot)=5. Teks jawaban skala ternyata SAMA
 * PERSIS di semua 21 soal (bukan per-soal), jadi disimpan sekali sbg konstanta,
 * bukan diulang di tiap baris data.
 *
 * Kolom legacy `iddep` (varian jawaban per departemen) & `ket_jawaban` (penjelasan
 * detail per opsi) TIDAK di-port: `iddep` diverifikasi SELALU 1 di 126 baris (tidak
 * pernah bervariasi di data nyata), `ket_jawaban` di luar scope skema JawabanSoftComp
 * sekarang -- konsisten dgn penyederhanaan yang sama seperti modul lain di project ini.
 */
class SoftCompMasterSeeder extends Seeder
{
    /** Teks 6 opsi jawaban skala, identik di semua soal (bobot 5 = tertinggi, 0 = terendah). */
    private const OPSI_JAWABAN = [
        5 => 'Mendorong terciptanya lingkungan kerja dengan penuh perilaku/kompetensi tersebut',
        4 => 'Mampu menjadi model positif perilaku/kompetensi tersebut',
        3 => 'Konsisten menjaga perilaku/kompetensi tersebut',
        2 => 'Sering menunjukkan perilaku/kompetensi tersebut',
        1 => 'Kadang menunjukkan perilaku/kompetensi tersebut',
        0 => 'Tidak menunjukkan perilaku/kompetensi tersebut',
    ];

    /** 21 soal asli, dikelompokkan per kategori (urutan sesuai `tipe.nourut` & `soal.idsoal` asli). */
    private const DAFTAR_SOAL = [
        'Kompetensi Inti' => [
            ['Stakeholder Satisfaction (SS)', 'Bagaimana kecakapan karyawan yang Anda nilai saat ini dalam memberikan layanan yang terbaik kepada seluruh pemangku kepentingan perusahaan (pemangku kepentingan yaitu karyawan/rekan kerja, pemegang saham, customer, supplier, instansi pemerintah, bank, dll) ?'],
            ['Innovation & Total Value Added (Inn)', 'Bagaimana kemampuan karyawan yang Anda nilai saat ini dalam melakukan terobosan inovatif berupa ide, gagasan yang kreatif, dan program kerja nyata yang mendukung pencapaian target kinerja yang dimilikinya ?'],
            ['Integrity & Ethics (Ing)', 'Bagaimana kepatuhan karyawan yang Anda nilai saat ini dalam berperilaku sesuai dengan aturan dan nilai-nilai yang berlaku di perusahaan baik dalam lingkungan internal maupun eksternal ?'],
            ['Teamwork & Synergi (TW)', 'Bagaimana kepiawaian karyawan yang Anda nilai saat ini dalam bekerja sama dan bersinergi dengan saling percaya, saling menghargai, dan saling mendukung demi mewujudkan tujuan perusahaan ? '],
        ],
        'Kompetensi Peran' => [
            ['Business Acumen (BA)', 'Bagaimana kemampuan karyawan yang Anda nilai saat ini dalam memahami dan menghadapi berbagai situasi bisnis termasuk segala risiko serta peluangnya dengan tajam dan akurat untuk mendapatkan hasil yang menguntungkan bagi perusahaan ?'],
            ['Strategic Thinking (ST)', 'Bagaimana kemahiran karyawan yang Anda nilai saat ini dalam merumuskan dan mengambil tindakan strategis jangka pendek ataupun jangka panjang untuk kepentingan perusahaan ?'],
            ['Developing Others (DEV)', 'Bagaimana kemampuan karyawan yang Anda nilai saat ini dalam memberikan saran, bantuan, bimbingan, dan umpan balik kepada rekan kerja dengan tujuan mengembangkan kompetensi rekan kerjanya?'],
            ['Driving Execution (DE)', 'Bagaimana kemampuan karyawan yang Anda nilai saat ini dalam mengeksekusi/mengimplementasikan strategi atau rencana kerja sehingga mencapai sasaran yang telah dibuat ?'],
            ['Change Leadership (CL)', 'Bagaimana kebiasaan karyawan yang Anda nilai saat ini dalam menggerakkan dan mengajak karyawan untuk menghadapi perubahan lingkungan bisnis perusahaan?'],
            ['Analytical Thinking (AT)', 'Bagaimana kemahiran karyawan yang Anda nilai saat ini dalam mengidentifikasi dan menguraikan  permasalahan yang sedang dihadapi secara detail dan terperinci kemudian mencari solusinya secara sistematis sesuai fakta-fakta yang ada?'],
            ['Conceptual Thinking (CT)', 'Bagaimana kemahiran karyawan yang Anda nilai saat ini dalam menyimpulkan konsep dari informasi yang saling berkaitan menggunakan berbagai sudut pandang dan pengalaman masa lalu untuk menyelesaikan suatu masalah?'],
            ['Technical Expertise (TE)', 'Bagaimanakah pengetahuan dan keterampilan karyawan yang anda nilai saat ini baik secara teknis maupun manajerial dalam bidang pekerjaannya ?'],
            ['Business Process Orientation (BPO)', 'Bagaimanakah kemampuan karyawan yang Anda nilai saat ini dalam memahami proses bisnis perusahaan serta tindakannya dalam melakukan langkah - langkah perbaikan dan pengembangan proses bisnis tersebut?'],
        ],
        'Kompetensi Pendukung' => [
            ['Information Seeking (INF)', 'Bagaimanakah upaya/usaha karyawan yang Anda nilai saat ini dalam mencari dan mengumpulkan informasi berhubungan dengan pekerjaannya, agar dapat mengambil keputusan yang tepat?'],
            ['Concern For Order (CO)', 'Bagaimanakah dorongan dalam diri karyawan yang Anda nilai saat ini dalam memastikan ketepatan/ketelitian data, informasi, dan proses kerjanya agar menghasilkan pekerjaan yang berkualitas?'],
            ['Self Confidence (SCF)', 'Bagaimana kepercayaan/keyakinan karyawan yang Anda nilai saat ini pada kemampuan dirinya sendiri untuk menyelesaikan suatu tugas pada pekerjaannya?'],
            ['Self Control (SCT)', 'Bagaimana kemampuan karyawan yang Anda nilai saat ini dalam mengendalikan / mengontrol dirinya ketika sedang bekerja dibawah tekanan? '],
            ['Relationship Building (RB)', 'Bagaimanakah upaya/usaha karyawan yang Anda nilai saat ini dalam menjalin dan membina hubungan sosial atau jejaring sosial yang baik untuk mendukung proses bisnis perusahaan ?'],
            ['Flexibility (FLX)', 'Bagaimana kemampuan karyawan yang Anda nilai saat ini dalam menyesuaikan diri dan bekerja secara efektif dengan berbagai rekan atau kelompok kerja yang memiliki perbedaan pandangan, kemampuan, ataupun cara kerja?'],
            ['Interpersonal Communication (IC)', 'Bagaimana kemampuan karyawan yang Anda nilai saat ini dalam berkomunikasi secara jelas dan efektif dengan orang-orang di dalam dan di luar perusahaan?'],
            ['Organizational Awareness (OA)', 'Bagaimana kemampuan karyawan yang Anda nilai saat ini dalam  memahami struktur organisasi dan politik organisasi sehingga dapat bekerja dengan baik dalam lingkup perusahaan yang dinamis ?'],
        ],
    ];

    public function run(): void
    {
        // penjelasan panjang (indikator perilaku) per pilihan
        $panjang = json_decode(file_get_contents(__DIR__.'/data/soft_comp_jawaban_panjang.json'), true);

        $urutanKategori = ['Kompetensi Inti' => 1, 'Kompetensi Peran' => 2, 'Kompetensi Pendukung' => 3];
        $soalTersimpan = [];

        foreach (self::DAFTAR_SOAL as $namaKategori => $daftarSoalKategori) {
            $tipe = TipeSoftComp::updateOrCreate(
                ['nama' => $namaKategori === 'Kompetensi Inti' ? TipeSoftComp::NAMA_INTI : $namaKategori],
                ['urutan' => $urutanKategori[$namaKategori]]
            );

            foreach ($daftarSoalKategori as $urutanSoal => [$kompetensi, $deskripsi]) {
                $soal = SoalSoftComp::updateOrCreate(
                    ['kompetensi' => $kompetensi],
                    [
                        'tipe_soft_comp_id' => $tipe->id,
                        'deskripsi' => $deskripsi,
                        'urutan' => $urutanSoal + 1,
                    ]
                );
                $soalTersimpan[] = $soal;

                foreach (self::OPSI_JAWABAN as $bobot => $teks) {
                    JawabanSoftComp::updateOrCreate(
                        ['soal_soft_comp_id' => $soal->id, 'bobot' => $bobot],
                        ['jawaban' => $teks, 'keterangan' => $panjang[$kompetensi][$bobot] ?? null, 'nourut' => 6 - $bobot]
                    );
                }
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
