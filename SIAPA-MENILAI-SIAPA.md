# Siapa Menilai Siapa — Konsep Eligibility Penilai Soft Comp

## Latar Belakang Masalah

Perusahaan (PT Petrosida Gresik) punya struktur 3 Direktorat yang masing-masing membawahi
beberapa Departemen. Sistem butuh penilaian 360° (rekan kerja saling menilai kompetensi), tapi
ada 2 syarat dari kasus nyata di lapangan:

1. **Maksimal 1 orang bisa jadi penilai untuk 10 orang** dalam satu periode — supaya beban
   penilaian tidak numpuk di segelintir orang.
2. **Penilai dan yang dinilai harus benar-benar saling kenal.** Pernah ada kasus staf penjualan
   di Kalimantan dinilai oleh staf kantor pusat yang sama sekali tidak dikenalnya, padahal staf
   itu sebenarnya cuma kenal beberapa orang spesifik di kantor pusat. Sistem lama memilih penilai
   secara acak/manual tanpa mempertimbangkan hal ini.

Tujuan desain ini: memastikan sistem **tidak pernah** menaruh orang asing sebagai penilai secara
diam-diam, sekaligus tetap memungkinkan penilaian lintas departemen kalau memang ada relasi kenal
yang nyata.

## Struktur Organisasi

Tabel `direktorat` ditambahkan sebagai level di atas `departemen`, mengikuti SK Struktur
Organisasi resmi PT Petrosida Gresik:

```
Direktorat Utama    → Satuan Pengawas Internal, Diperbantukan PT Yasida Makmur Abadi
Direktorat Keuangan → Administrasi Keuangan, SDM & Tata Kelola, Rantai Pasok
Direktorat Operasi  → Komersial, Produksi, Riset & Pengembangan, SPM Penagihan Piutang Macet
```

## Aturan Eligibility "Kenal"

Ini inti penyelesaian masalah lintas departemen. Diimplementasikan di
`App\Models\KenalKaryawan::kenal($nikA, $nikB)`:

| Relasi | Status | Perlu dicatat manual? |
|---|---|---|
| Satu departemen yang sama | **Otomatis eligible** | Tidak — dianggap wajar saling kenal |
| Beda departemen, tapi satu direktorat | Eligible **hanya kalau** ada baris di tabel `kenal_karyawan` | **Ya, wajib** |
| Beda direktorat | **Diblok secara default** | Ya, override manual khusus |

Tabel `kenal_karyawan` menyimpan pasangan NIK (`nik_a`, `nik_b`), bersifat **permanen** (tidak
per-periode) dan **hanya bisa diisi admin/SDM** — bukan self-service karyawan. Dikelola lewat
halaman `/master-data/kenal-karyawan`, yang juga punya panel "Cek: Siapa Bisa Menilai Siapa"
untuk melihat daftar kandidat eligible seseorang sebelum melakukan assignment.

## Batas Maksimal Jadi Penilai (Cap 10)

`SimpanPenilaiSoftCompRequest::MAX_JADI_PENILAI = 10` — satu NIK maksimal muncul sebagai penilai
di 10 baris `PenilaiSoftComp` dalam satu periode, dihitung lintas semua 8 slot penilai. Pola ini
mengikuti persis `MenilaiSki::MAX_RATE` yang sudah ada di modul SKI sebelumnya. Cap ini **berbeda
dan terpisah** dari cap 8-slot-per-baris yang sudah ada sejak awal di skema `PenilaiSoftComp`
(`penilai_1`..`penilai_8`) — cap 8 itu tentang berapa orang menilai 1 karyawan, cap 10 ini tentang
berapa kali 1 orang jadi penilai untuk orang-orang berbeda.

## Algoritma Auto-Generate (`php artisan softcomp:generate-penilai {periode}`)

Ada 3 jalur pemilihan penilai, dicek berurutan per karyawan — yang pertama cocok yang dipakai:

### Jalur 1 — Posisi Atasan/Manajerial (Direktur/SVP/VP-AVP)

Kalau `jabatan.urutan <= 3`, 8 penilai diambil **acak** dari seluruh karyawan aktif, tanpa cek
eligibility "kenal" sama sekali dan tanpa dibatasi departemen/direktorat. Level ini dianggap
cukup luas jaringannya untuk dinilai siapa saja. Dites: 2 pemanggilan `pilihPenilaiRandom()`
berturut-turut untuk target yang sama menghasilkan susunan penilai yang berbeda, membuktikan
memang acak, bukan deterministik.

### Jalur 2 — Departemen Komersial (Penjualan) dengan Bawahan Tercatat

Kalau bukan posisi atasan (Jalur 1 menang duluan kalau overlap) DAN departemennya Komersial DAN
punya bawahan tercatat di `atasan_karyawan` (dibalik arahnya: siapa saja yang mencatat orang ini
sebagai `atasan_nik` mereka) — bawahan langsung itu **diprioritaskan** jadi penilai, meniru
struktur berjenjang penjualan (mis. Area Manager dinilai staf area-nya). Kalau bawahan kurang dari
8, sisa slot diisi **rekan satu Departemen Komersial secara acak** — seluruh Komersial dianggap
saling kenal walau beda wilayah (mis. Sumatra & Manado), sesuai keputusan atasan. (Sebelumnya
penilai dibatasi hanya bawahan dan tidak dialihkan, sehingga banyak Area Manager hanya dapat 0-5
penilai.) Tetap tunduk pada cap 10 → 8 kali jadi penilai.

**Prasyarat data**: jalur ini baru berfungsi kalau tabel `atasan_karyawan` sudah diisi untuk
struktur berjenjang Komersial (VP Wilayah → Area Manager → Asisten Area Manager → staf). Data
jabatan Komersial saat ini cuma teks bebas (mis. "Area Manager Jawa Timur & Bali", "Asisten Area
Manager Jawa Timur I/II/IV") — sengaja **tidak** di-parse otomatis dari teks jabatan (berisiko
salah kelompokkan karena variasi penulisan, dan menyalahi keputusan desain `ImportPegawai.php`
yang menolak tebak-tebakan dari teks jabatan). Sampai data ini diisi manual oleh admin/SDM,
karyawan Komersial otomatis fallback ke Jalur 3.

### Jalur 3 — Aturan Umum (selain 1 & 2 di atas)

8 slot dibagi 2 kelompok, dengan pengalihan sisa jatah kalau salah satu kelompok kekurangan
kandidat:

| Kelompok | Jatah | Syarat eligibility |
|---|---|---|
| Atasan + Rekan Departemen (gabung) | 5 | Atasan: tidak dicek "kenal" (otomatis dianggap kenal). Rekan departemen: otomatis eligible |
| Rekan lintas departemen (1 direktorat) | 3 | Wajib ada baris eksplisit di `kenal_karyawan` |

Di dalam kelompok gabungan "Atasan + Dept", kandidat atasan diprioritaskan mengisi duluan
(biasanya cuma 1 atasan tercatat per karyawan), sisanya diisi rekan satu departemen sampai total
5. Kalau kelompok ini tidak sampai 5 (departemen kecil, atasan tidak tercatat), sisanya dicoba
diisi dari kelompok lintas-direktorat (dan sebaliknya) — pengalihan ini **tidak pernah** melanggar
aturan eligibility: kandidat lintas-direktorat tetap harus 1 direktorat dan tetap harus ada baris
`kenal_karyawan`, tidak ada jalan pintas keluar dari batas itu.

Contoh nyata di data 234 pegawai: cuma 6 orang yang punya baris `atasan_karyawan` (kebanyakan
karyawan belum ada assignment atasan) — jadi mayoritas jatah kelompok "Atasan+Dept" otomatis
terisi dari Rekan Departemen saja.

**Data awal `kenal_karyawan`**: karena tabel ini sempat 0 baris (semua kelompok Lintas Direktorat
kosong, teralihkan ke Atasan+Dept — terlihat nyata saat admin cek 1 karyawan lewat panel "Cek:
Siapa Bisa Menilai Siapa", 8/8 slotnya semua dari departemen sendiri), dibuat command sekali-jalan
`php artisan kenal:generate-selevel` yang mengisi `kenal_karyawan` otomatis: 2 karyawan beda
departemen tapi 1 direktorat dianggap "kenal" kalau level jabatannya sama/berdekatan (selisih
`jabatan.urutan` ≤1, opsional via `--selisih=N`). Dijalankan sekali menghasilkan 3.942 pasangan.
`KenalKaryawan::kenal()` sendiri **tidak diubah** — command ini cuma mengisi data seperti admin
isi manual lewat UI, baris hasilnya tetap terlihat & bisa dihapus satu-satu di halaman Relasi
Kenal Karyawan kalau ada yang dianggap tidak tepat.

### Aturan Bersama (berlaku di semua 3 jalur)

Setiap kandidat difilter oleh cap 10 (`MAX_JADI_PENILAI` — skip kalau sudah kena batas) dan
`akses='admin'` dikecualikan total dari populasi (baik sebagai target maupun kandidat penilai).

**Kalau 8 slot tetap tidak bisa terpenuhi** setelah pengalihan (Jalur 3, kandidat di 2 kelompok
benar-benar habis), command **tidak memaksakan** — sisa slot dibiarkan kosong dan dilaporkan
sebagai warning ke admin untuk dilengkapi manual. Hasil generate ini adalah **draft**, bukan
keputusan final — admin masih bisa mengedit tiap slot lewat halaman Assignment Penilai, dengan
dropdown yang sudah difilter hanya menampilkan kandidat yang benar-benar eligible.

**Catatan performa**: pengecekan "kenal" dan "bawahan tercatat" dimuat sekali di awal command
(bukan query database per pasangan kandidat) — versi awal yang query per-pasangan sempat timeout
pada 232 karyawan (>120 detik), setelah dioptimalkan jadi ~1.4 detik. Perubahan komposisi jatah
(2/3/3 → 5/3) dan penambahan Jalur 1 & 2 tetap mempertahankan optimisasi ini — dites ulang tetap
~1.4 detik setelah perubahan.

## Studi Kasus: Staf Daerah dengan Kenalan Terbatas

Kembali ke kasus staf penjualan di Kalimantan yang cuma kenal beberapa orang di kantor pusat:

- **Kalau departemennya di daerah itu sudah cukup besar** (7-8 rekan kerja) → otomatis terisi
  penuh dari rekan satu departemen. Tidak perlu langkah tambahan apa pun.
- **Kalau departemennya kecil** → sisa slot dicoba diisi lintas departemen, **tapi hanya kalau**
  admin/SDM sudah lebih dulu mencatat relasi kenal staf itu dengan orang-orang spesifik di kantor
  pusat lewat halaman Relasi Kenal Karyawan. Tanpa pencatatan ini, sistem membiarkan slot kosong
  dan melaporkannya sebagai warning — **tidak pernah** mengisi dengan orang asing secara diam-diam.

**Alur kerja yang disarankan di dunia nyata:**

1. SDM identifikasi siapa kenal siapa untuk kasus-kasus khusus semacam ini (di luar pola
   "selevel + 1 direktorat" yang sudah otomatis ter-generate oleh `kenal:generate-selevel`).
2. Catat pasangan tersebut lewat `/master-data/kenal-karyawan` (form tambah, pilih 2 karyawan).
3. Jalankan `softcomp:generate-penilai`, atau kalau assignment sudah kadung dibuat sebelumnya,
   edit manual slot penilainya lewat halaman Assignment Penilai — dropdown-nya otomatis hanya
   menampilkan kandidat yang eligible berdasarkan aturan di atas.

## Data Awal `kenal_karyawan` (`php artisan kenal:generate-selevel`)

Command sekali-jalan untuk mengisi data awal relasi "kenal" lintas departemen, dibuat setelah
ditemukan bahwa tabel `kenal_karyawan` kosong (0 baris) membuat kelompok Lintas Direktorat di
`softcomp:generate-penilai` selalu kosong dan teralihkan semua ke Rekan Departemen — jauh dari
komposisi 5+3 yang diharapkan.

**Aturan**: 2 karyawan beda departemen tapi **1 direktorat yang sama**, dengan level jabatan
**sama atau berdekatan** (selisih `jabatan.urutan` ≤1, bisa diubah lewat `--selisih=N`) dianggap
otomatis kenal — meniru pola pertemuan lintas departemen yang wajar terjadi di level jabatan
serupa (mis. sesama Staf Muda beda departemen 1 direktorat sering ketemu rapat/koordinasi).

**Yang TIDAK diubah**: `KenalKaryawan::kenal()` tetap membaca dari tabel seperti biasa — command
ini murni mengisi data, bukan mengubah logika eligibility. Baris yang dihasilkan tetap terlihat
dan bisa dihapus satu per satu di halaman Relasi Kenal Karyawan kalau ternyata ada pasangan yang
dianggap tidak tepat oleh admin/SDM.

**Hasil dijalankan di data 235 karyawan**: 3.942 pasangan baru. Setelah itu 231 assignment
`PenilaiSoftComp` periode 2026 yang belum punya sesi penilaian sungguhan di-generate ulang
(dihapus lalu `softcomp:generate-penilai` dijalankan lagi) supaya komposisinya mencerminkan
data kenal yang baru — 4 assignment yang sudah terkait sesi `PenilaianSoftComp` (termasuk 3 yang
sudah `tersimpan='y'`, alias sudah selesai dinilai) sengaja **dikecualikan**, tidak ikut dihapus,
supaya tidak memutus acuan sesi yang sudah berjalan/selesai.

## Referensi File

| Bagian | File |
|---|---|
| Struktur Direktorat | `app/Models/Direktorat.php`, migrasi `2026_08_20_010000_create_direktorat_table.php` |
| Aturan "kenal" | `app/Models/KenalKaryawan.php`, migrasi `2026_08_20_010001_create_kenal_karyawan_table.php` |
| Admin UI Relasi Kenal | `app/Http/Controllers/Admin/KenalKaryawanController.php`, `resources/views/master-data/kenal-karyawan/index.blade.php` |
| Cap 10 | `app/Http/Requests/SimpanPenilaiSoftCompRequest.php` |
| Auto-generate | `app/Console/Commands/GeneratePenilaiSoftComp.php` |
| Data awal kenal_karyawan (selevel + 1 direktorat) | `app/Console/Commands/GenerateKenalSelevel.php` |
| Assignment manual (edit per slot) | `app/Http/Controllers/PenilaiSoftCompController.php`, `resources/views/master-data/penilai-soft-comp.blade.php` |
