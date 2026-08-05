# Asumsi Skema Database Produksi (Sementara, Belum Terverifikasi)

**Status**: Tidak ada akses ke database produksi, `dbcon.php`, atau dokumentasi apa pun selain file `.php` di root project ini. Semua asumsi di bawah ini disimpulkan murni dari **membaca query SQL di kode**, bukan dari data produksi asli.

Dokumen ini adalah pengganti sementara untuk bagian "Audit database produksi" di [TODO-CODING-LARAVEL.md](TODO-CODING-LARAVEL.md) yang sebenarnya blocking. Tujuannya: supaya coding Fase 2/3/4 (migrasi modul SKI/Hard/Soft) bisa **jalan terus** tanpa menunggu akses produksi, dengan risiko yang jelas ditandai.

**WAJIB dilakukan begitu akses produksi tersedia**: jalankan ulang audit sungguhan (`SELECT COUNT(*)`, cek `information_schema`) dan cocokkan dengan asumsi di sini. Kalau ada yang meleset, migration Laravel yang sudah dibuat berdasarkan asumsi ini harus direvisi sebelum data produksi sungguhan dipindahkan.

## Aturan penetapan asumsi

Karena tidak ada data untuk dicek, asumsi diambil dengan heuristik berikut, urut prioritas:
1. Tabel yang dipakai di alur **login** (`confirm_login.php`) dan **file paling baru/aktif** (`index.php`, `getOpsiPenilai_ski.php`, dll) dianggap "menang" — ini yang paling mustahil dead code karena dipakai tiap kali user login.
2. Kalau ada 2 varian nama tabel dan salah satu dipakai jauh lebih banyak file, yang lebih banyak dipakai dianggap aktif.
3. Kalau ragu, tabel bersuffix `2` menang atas versi legacy singular (pola konsisten di seluruh eksplorasi sebelumnya: `pegawai2` dipakai login, `pegawai` tidak).

## Tabel yang DIASUMSIKAN aktif (dipakai sebagai basis migration Laravel)

| Domain | Tabel yang diasumsikan aktif | Alasan | Tabel yang diasumsikan dead/legacy |
|---|---|---|---|
| Pegawai | `pegawai2` | Dipakai `confirm_login.php` (query login) | `pegawai` |
| Jabatan | `jabatan2` | Dipakai `confirm_login.php` | `jabatan`, `jabatan1` |
| Departemen | `departemen2` | Dipakai `confirm_login.php` | `departemen` |
| Setting | `setting2` | Dipakai `confirm_login.php` (periode/kuartal aktif) | `t_setting_nilai` |
| Soal SKI | `soal_ski2` | Dipakai `master_soal_ski.php`, `getDataTargetSKI.php` (flow utama) | `soal_ski` |
| Jawaban SKI | `jawaban_ski2` | Dipakai bersamaan `soal_ski2` | `jawaban_ski` |
| Standar SKI | `standarpeg_ski2` | Dipakai `getDataTargetSKI.php`, `t_standar_ski.php` | `standarpeg_ski` |
| Evidence SKI | `jawab_ski_pegawai` | Satu-satunya nama ditemukan, tidak ada varian "2" | (tidak ada legacy tersaing) |
| Evidence Kewajiban | `jawab_ski_kewajiban` | Sama seperti di atas | (tidak ada legacy tersaing) |
| Assignment penilai SKI | `menilai_ski` | Dipakai `app_ski.php`, `verifikasi_ski.php` | — |
| Proses penilaian SKI | `proses_penilaian_ski2` | Dipakai `verifikasi_nilai_ski.php` | — |
| View hasil SKI | `vw_hasilnilai_ski` | Dipakai `detailNilai_ski.php`, `hasilNilaiSKIdownloadExport.php` | — |
| **Hard Competency** | **`penilaian_hard`** (DUGAAN, bukan `penilaianHard`/`penilaianhard`) | Konvensi penamaan snake_case konsisten dengan tabel modern lain di sistem ini; TIDAK BISA dipastikan dari kode saja — **risiko tertinggi di seluruh dokumen ini** | `penilaianHard`, `penilaianhard` (salah satunya mungkin yang benar, bukan `penilaian_hard`) |
| View hasil Hard | `vw_hasilnilaiHard` | Nama persis ditemukan di `hasilNilaiHarddownloadExport.php` | — |
| **Soft/KKJ proses** | `proses_penilaian2` (DUGAAN, bukan `prosespenilaian2`) | Pola suffix `2` konsisten dengan tabel modern lain | `prosespenilaian2` |
| View hasil Soft | `vw_hasilnilai` | Dipakai `fungsiNilai.php` (`hitungSoftKKJ`) | — |

## Yang PALING tidak pasti (perlu perhatian ekstra saat audit produksi nanti)

1. **`penilaian_hard` vs `penilaianHard` vs `penilaianhard`** — tiga varian ejaan/casing ditemukan di kode, dipakai di total 14 file berbeda. Tidak ada cara memastikan mana yang benar-benar ada sebagai tabel MySQL asli tanpa mengeksekusi query ke database sungguhan (MySQL default case-insensitive untuk nama tabel di Windows, tapi case-sensitive di Linux — kalau server produksi Linux, salah pilih casing = error langsung).
2. **`proses_penilaian2` vs `prosespenilaian2`** — sama, dua ejaan mirip, tidak bisa dibedakan dari kode saja.
3. **`soal_ski_wajib`** — muncul di `upload_kewajiban_data.php` dengan indikasi bug (hasil query di-print salah kolom saat eksplorasi awal) — kemungkinan tabel setengah jadi/tidak terpakai penuh. Diasumsikan **TIDAK dipakai** sebagai sumber kebenaran boundary indicator (modul KPI Individu pakai skema baru `boundary_indicator` sendiri, sudah independen dari tabel ini).

## Implikasi untuk migration Laravel Fase 2/3/4

- Migration untuk modul **SKI utama** (Fase 2) bisa dibuat sekarang mengikuti asumsi di atas — risiko rendah, karena `soal_ski2`/`standarpeg_ski2`/dst muncul konsisten di banyak file aktif.
- Migration untuk **Hard Competency** (Fase 3) **JANGAN dibuat dulu dengan nama tabel final** — buat dengan nama kerja sementara (`penilaian_hard` sebagai default dugaan terbaik), tapi tandai eksplisit di migration file sebagai `-- ASUMSI, VERIFIKASI KE PRODUKSI SEBELUM MIGRASI DATA SUNGGUHAN`.
- Migration untuk **Soft/KKJ** (Fase 4) sama perlakuannya dengan Hard — tandai `proses_penilaian2` sebagai dugaan.
- **Jangan pernah jalankan migrasi data sungguhan** (copy data dari tabel lama ke skema Laravel baru) berdasarkan dokumen ini saja — dokumen ini hanya untuk memungkinkan **coding struktur/skema** berjalan duluan, bukan untuk keputusan final data.

## Cara memperbarui dokumen ini begitu akses produksi didapat

1. Jalankan queries berikut di MySQL produksi (read-only, aman):
   ```sql
   SHOW TABLES LIKE '%penilaian%hard%';
   SHOW TABLES LIKE '%proses_penilaian%';
   SELECT COUNT(*) FROM pegawai;  -- bandingkan dengan
   SELECT COUNT(*) FROM pegawai2;
   -- ulangi untuk tiap pasangan legacy/2 di tabel di atas
   ```
2. Update tabel di dokumen ini dengan hasil sebenarnya.
3. Cari-ganti nama tabel dugaan di migration Laravel yang sudah dibuat (`grep -r "penilaian_hard" laravel-pak/database/migrations/`) dengan nama yang benar.
4. Hapus dokumen ini atau ganti judul jadi "Audit Skema Produksi (Terverifikasi)" setelah semua baris tervalidasi.
