# Langkah Selanjutnya — Panduan Kerja

Dokumen ini menjawab: **"habis ini saya harus ngapain?"**

Ditulis karena programmer sebelumnya tidak meninggalkan dokumentasi, jadi banyak hal harus disimpulkan dari membaca kode. Semua hasil "meraba-raba" itu dikumpulkan di sini dan di [ASUMSI-SKEMA-PRODUKSI.md](ASUMSI-SKEMA-PRODUKSI.md) supaya tidak perlu diulang.

Dokumen pendamping:
- [TODO-CODING-LARAVEL.md](TODO-CODING-LARAVEL.md) — checklist lengkap semua fase
- [ASUMSI-SKEMA-PRODUKSI.md](ASUMSI-SKEMA-PRODUKSI.md) — tebakan nama tabel produksi + risikonya

---

## Ringkasan posisi saat ini

| Fase | Modul | Progres | Status |
|---|---|---|---|
| 0 | Fondasi (login, hak akses) | 14/20 | Jalan; sisanya butuh akses server |
| 1 | KPI Individu | 14/16 | Jalan di lokal |
| 2 | KPI SoftComp (SKI) | 39/43 | Jalan di lokal, lengkap s.d. export |
| 3 | Hard Competency | 0/11 | **Belum mulai** |
| 4 | Soft Competency (KKJ) | 12/23 | **Separuh** — penyiapan data selesai |
| 5 | Matikan aplikasi lama | 0/6 | Belum bisa |

**Catatan penting**: belum ada satu modul pun yang dipakai user sungguhan di produksi. Semua masih terverifikasi di lokal. Menurut kriteria roadmap sendiri, Fase 1 & 2 belum bisa disebut "selesai".

---

## LANGKAH 1 — Rumus outlier (SEBAGIAN TERJAWAB)

**Update**: bagian rumusnya sudah diputuskan (lihat di bawah) dan diimplementasikan di `laravel-pak/app/Services/OutlierCalculator.php` + `laravel-pak/tests/Unit/OutlierCalculatorTest.php`. Yang masih terbuka cuma pertanyaan #2 (asal-usul aturan dari SDM). Bukan lagi prioritas yang memblokir — lihat LANGKAH 2.

**Masalahnya**: di `filterOutlier.php` ada fungsi yang membuang nilai ekstrem sebelum dirata-rata. Kalau semua penilai memberi nilai **sama persis**, rumusnya memakai batas `±2` — dan tidak ada penjelasan kenapa angkanya 2.

Contoh konkret dampaknya:
> 8 penilai semua memberi nilai 3. Karena semua sama, batas jadi 1 sampai 5 — semua nilai lolos, rata-rata 3. Tapi kalau angkanya bukan 2 melainkan 1, batasnya jadi 2 sampai 4 — hasilnya tetap 3. **Angka ini baru berpengaruh saat ada satu penilai yang menyimpang jauh.**

**Ternyata dampaknya lebih parah dari itu**: skala nilai di sistem ini cuma **1-4** (`jawaban_soft_comp.bobot`). Batas `±2` lebih lebar dari skala itu sendiri, jadi aturan buang-outlier **tidak pernah aktif sama sekali** — `[3,3,3,3,4]` (4 penilai sepakat nilai 3, 1 penilai menyimpang ke nilai 4) menghasilkan rata-rata 3.2, persis sama dengan rata-rata polos tanpa filter apa pun.

**Keputusan** (dari pemilik produk, 2026-08-10): batas fallback diganti dari `±2` menjadi **`±0.5`**. Pada skala bilangan bulat 1-4, artinya "kalau penilai sudah bulat sepakat, nilai berapa pun yang menyimpang dibuang" — `[3,3,3,3,4]` sekarang menghasilkan 3.0 (nilai 4 dibuang). Pengali `1.5×IQR` untuk kasus penilai tidak sepakat tidak berubah.

**Yang sudah terjawab:**
1. ~~Kenapa angkanya 2?~~ **TERJAWAB**: tidak pernah divalidasi/diuji, diganti jadi `±0.5` (lihat keputusan di atas).
2. Apakah aturan "buang nilai ekstrem" ini memang dikehendaki SDM, atau muncul sendiri dari programmer? — **MASIH TERBUKA**. Angka penggantinya sudah diputuskan, tapi belum ada konfirmasi tertulis dari SDM soal asal-usul aturan ini sendiri.
3. ~~Kalau penilai kurang dari 4 orang, sistem lama tidak membuang apa pun. Apakah itu disengaja?~~ **TERJAWAB**: ya, dipertahankan.
4. ~~Nilai 0 dianggap "tidak menilai" dan diabaikan. Apakah benar begitu maksudnya?~~ **TERJAWAB**: ya, benar.

**Sisa yang dibutuhkan**: jawaban **tertulis** dari SDM khusus untuk pertanyaan #2 (email/chat yang bisa disimpan). Penjelasan lengkap rumus & keputusan sudah ada di docblock const `OutlierCalculator::TOLERANSI_SAAT_SERAGAM` — tidak perlu file `ATURAN-BISNIS-OUTLIER.md` terpisah, cukup rujuk ke situ supaya tidak ada dua sumber yang bisa berbeda.

---

## LANGKAH 2 — Minta akses / dump database produksi ⭐ PRIORITAS

**Kenapa penting**: memblokir Fase 3, sebagian Fase 4, dan seluruh Fase 5. Semua struktur tabel yang sudah dibuat berdasarkan **tebakan dari membaca kode**, bukan data asli.

**Yang diminta ke pemilik server** (cukup salah satu):
- Akses read-only ke database produksi, **atau**
- Hasil dump struktur saja (tanpa data): `mysqldump --no-data nama_database > struktur.sql`

**Kalau dapat akses, jalankan ini** dan simpan hasilnya:

```sql
-- 1. Tabel mana yang benar-benar dipakai (yang kosong = kemungkinan mati)
SELECT table_name, table_rows FROM information_schema.tables
WHERE table_schema = DATABASE() ORDER BY table_rows DESC;

-- 2. PALING PENTING: isi vw_hasilnilai -- ini SQL view yang dipakai
--    perhitungan nilai Soft Competency, tapi definisinya TIDAK ADA di kode
SHOW CREATE VIEW vw_hasilnilai;
SHOW CREATE VIEW vw_hasilnilai_ski;
SHOW CREATE VIEW vw_hasilnilaiHard;

-- 3. Pastikan ejaan tabel Soft Comp yang benar (kode lama pakai 2 ejaan berbeda)
SHOW TABLES LIKE '%penilaian2%';

-- 4. Pastikan varian nama tabel Hard (kode lama pakai 3 ejaan berbeda)
SHOW TABLES LIKE '%hard%';
```

**Setelah dapat hasilnya**: cocokkan dengan tebakan di `ASUMSI-SKEMA-PRODUKSI.md`. Kalau ada yang meleset, struktur tabel Laravel yang sudah dibuat harus diperbaiki **sebelum** data asli dipindahkan.

---

## LANGKAH 3 — Sambil menunggu, pilih salah satu

Langkah 1 & 2 menunggu orang lain. Selagi menunggu, ada 2 pilihan yang bisa dikerjakan sekarang.

### Pilihan A — Lanjutkan Soft Competency yang tidak menyentuh perhitungan

Yang masih bisa dikerjakan tanpa menunggu jawaban rumus:
- **Form pengisian nilai oleh penilai** — penilai membuka daftar orang yang harus dinilai, lalu memilih jawaban skala 1–4 per soal. Ini murni simpan jawaban, belum menghitung apa-apa.
- **Tabel penyimpanan jawaban** (`penilaian_soft_comp` + detailnya). Bentuknya sudah jelas dari sistem lama.

Yang **tidak boleh** dikerjakan dulu: halaman Hasil Penilaian dan perhitungan skor.

> Catatan desain: sistem lama menyimpan nilai dalam kolom melebar `penilai1` s.d. `penilai10` (satu kolom per penilai). Roadmap sudah memutuskan untuk **tidak meniru itu** — ganti jadi satu baris per penilai. Alasannya: kolom melebar bikin nambah penilai ke-11 harus ubah struktur tabel, dan di sistem lama `penilai9`/`penilai10` ternyata ditulis tapi **tidak pernah dibaca** saat menghitung nilai — jadi nilainya hilang diam-diam.

### Pilihan B — Mulai Hard Competency

Modul utuh yang belum ada sama sekali (0/11). Konsepnya paling sederhana dari semua modul: karyawan mengerjakan soal dalam batas waktu.

**Tapi ada PR audit dulu**: di sistem lama nama tabelnya punya 3 ejaan (`penilaian_hard`, `penilaianHard`, `penilaianhard`) tersebar di 14 file. Harus dipastikan mana yang dipakai — idealnya setelah Langkah 2 selesai.

**Rekomendasi**: ambil **Pilihan A**. Modul Soft Competency sudah separuh jalan, lebih baik diselesaikan sampai mentok daripada membuka modul baru yang juga akan macet menunggu audit database.

---

## LANGKAH 4 — Deploy staging (setelah Langkah 2)

Aturan di roadmap: satu modul harus **dipakai user sungguhan** sebelum modul berikutnya dimulai. Ini belum pernah terjadi.

Urutannya:
1. Siapkan server staging (bisa subdomain, mis. `beta.ski.petrosida-gresik.online`)
2. Pindahkan data master dulu: pegawai, jabatan, departemen, setting
3. Uji **1 departemen dulu**, jangan semua sekaligus
4. Jalankan 1 siklus penuh: buat soal → atur standar → nilai → verifikasi → lihat hasil
5. Cocokkan angka hasilnya dengan sistem lama untuk periode yang sama
6. Baru matikan modul versi PHP lama

---

## Hal yang perlu diketahui sebelum menyentuh kode

Hasil "meraba-raba" yang penting diingat:

**1. Jebakan nama "SoftComp"**
Modul **SKI** sudah di-rename di tampilan jadi **"KPI SoftComp"**. Itu **bukan** modul Soft Competency (KKJ). Dua modul berbeda, tabel berbeda, nama mirip. Ini sumber kebingungan terbesar di repo ini.

**2. Sistem lama punya beberapa bug yang jangan ditiru**
- Urutan penilai ditentukan `GROUP_CONCAT` tanpa urutan pasti → siapa jadi "penilai1" bisa berubah-ubah tiap kali diproses ulang
- `penilai9`/`penilai10` ditulis tapi tidak pernah dibaca saat menghitung
- Satu halaman menghitung 8 penilai, halaman lain menghitung 10 → status "sudah lengkap" bisa tidak konsisten
- Laporan "Sukses: N / Gagal: M" di proses penilaian salah hitung
- `hap.php` menghapus dari tabel `prosespenilaian2`, tapi file lain memakai `proses_penilaian2` — salah satu pasti tidak berfungsi

**3. Keamanan sistem lama**
Hampir semua query di aplikasi PHP lama menyisipkan input user langsung ke SQL (rentan SQL injection), dan servernya publik. Ini risiko nyata yang terpisah dari pekerjaan migrasi — sebaiknya disampaikan ke pemilik server.

**4. Aturan yang sudah disepakati untuk versi Laravel**
- Nama tabel bersih tanpa akhiran `2`
- Nilai standar (Std) diisi otomatis dari jenjang jabatan, **bukan** menebak dari teks nama jabatan seperti sistem lama
- Jangan hapus kode PHP lama sampai Fase 5 — itu jalur mundur kalau ada masalah

---

## Kalau ragu harus mulai dari mana

Urutan paling aman:

1. Kirim pertanyaan rumus outlier ke tim SDM (Langkah 1) — 15 menit, tidak perlu coding
2. Minta akses database ke pemilik server (Langkah 2) — 15 menit, tidak perlu coding
3. Sambil menunggu balasan, kerjakan form pengisian nilai Soft Competency (Langkah 3A)

Dua langkah pertama tidak butuh menunggu apa pun dan justru membuka paling banyak pekerjaan lanjutan.
