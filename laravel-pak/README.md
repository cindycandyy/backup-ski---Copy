# PAK (Penilaian Angka Kredit) — Sistem KPI

Aplikasi manajemen KPI karyawan: definisi KPI, pencapaian per kuartal, alur approval berjenjang, penilaian kompetensi (soft & hard), dan laporan gabungan nilai PAK.

## Arsitektur: Strangler Fig

Project ini adalah **rewrite bertahap** dari aplikasi PHP native lama (file-file `.php` di root repo, mis. `menilai.php`, `ski_karyawan.php`). Laravel (`laravel-pak/`) **connect ke database yang sama** (`db_pak`) dengan app lama — lihat komentar di `.env.example`. Artinya:

- Fitur baru dan yang sudah di-porting berjalan di Laravel.
- Fitur yang belum di-porting masih di app PHP lama, database dishare.
- Beberapa method controller punya docblock `Port <nama_file>.php` — itu petunjuk file lama mana yang jadi rujukan logika.

Kerjakan semua development di `laravel-pak/`. File PHP di root hanya referensi historis.

## Tech Stack

| Layer | Teknologi |
|---|---|
| Backend | PHP 8.2, Laravel 12 |
| Frontend | Blade + Alpine.js 3 + Tailwind CSS 4 (Vite), tanpa SPA framework |
| Database | MySQL (`db_pak`), Eloquent ORM |
| Queue / Session / Cache | driver `database` |
| Export | `barryvdh/laravel-dompdf` (PDF), `maatwebsite/excel` (Excel) |
| Testing | PHPUnit 11.5 |

## Setup Lokal

```bash
composer run setup   # install, copy .env, key:generate, migrate --force, npm install, npm run build
composer run dev     # jalan bareng: artisan serve, queue:listen, pail (log viewer), vite dev
composer run test    # config:clear + artisan test
```

Hal penting di `.env`:
- `DB_DATABASE=db_pak` — database yang sama dengan app PHP lama, jangan reset/migrate fresh sembarangan di dev/staging yang dishare.
- `APP_LOCALE=id` — format tanggal pakai `translatedFormat()`, Bahasa Indonesia.
- `SESSION_SECURE_COOKIE=true` wajib di production (HTTPS).
- Testing pakai database **terpisah**: `db_pak_testing` (bukan sqlite — pdo_sqlite tidak terpasang di environment dev). `RefreshDatabase` di test tidak akan menyentuh `db_pak` yang dipakai dev.

## Struktur Folder

```
app/Http/Controllers/          controller untuk flow karyawan
app/Http/Controllers/Admin/    controller khusus admin (approval, master data)
app/Http/Middleware/EnsureHasRole.php   RBAC, alias route "role:"
app/Http/Requests/             Form Request (validasi), termasuk Concerns/ValidatesFileSignature.php
app/Models/                    Eloquent model
app/Services/                  logika bisnis (kalkulasi skor, resolver approval, dll)
app/Console/Commands/          import data (Excel) via Artisan
database/migrations/           ~48 migration, nama berbahasa Indonesia
routes/web.php                 satu file route, semua di-group per role + inline comment penjelasan "kenapa"
resources/views/                Blade, per modul: kpi/, atasan/, soft-comp/, hard-comp/, laporan/, master-data/
tests/Feature/, tests/Unit/    PHPUnit
```

## Model Domain Inti

**`kpi_individu`** (`app/Models/KpiIndividu.php`) — satu definisi KPI per karyawan per periode (tahun). Field kunci: `nama`, `target`, `bobot`, `polaritas`, `frekuensi`, `kriteria_skor_1..4`.

Dua kolom status yang **berbeda tujuan**, jangan tertukar:
- `status` — lifecycle KPI itu sendiri (aktif / nonaktif).
- `status_approval` — posisi di alur approval: `draft → menunggu_atasan → menunggu_admin → aktif`, atau `ditolak`.

Approval berjenjang 2 atasan: `skor_atasan`, `skor_atasan_2`, plus `catatan_penolakan`, `ditolak_oleh` saat ditolak.

**`kpi_capaian_kuartal`** — pencapaian per KPI per kuartal (relasi `hasMany` dari KpiIndividu via `capaianKuartal()`, unique per KPI×kuartal×tahun). Punya sub-alur approval sendiri: `status_penilaian` (`belum_dinilai → menunggu_atasan_1 → ... → dikembalikan`), `klaim_skor`, `skor_final`, `dinilai_oleh`, `disetujui_oleh`.

**`kpi_capaian_dokumen`** — file bukti pendukung (banyak file per capaian), `belongsTo` ke `kpi_capaian_kuartal_id`, cascade delete. Ada kolom lama `dokumen_pendukung` (single file) di `kpi_capaian_kuartal` yang dipertahankan sebagai fallback backward-compat.

**`kpi_riwayat_approval`** — audit trail semua keputusan approve/reject/kembalikan.

**`atasan_karyawan`** — mapping atasan↔bawahan per periode (menentukan siapa approve siapa).

**`User`** (`app/Models/User.php`) — login pakai **NIK**, bukan email (`username()` di-override). Field `akses` = role (string tunggal), FK ke `Departemen`/`Jabatan`.

Modul lain (Soft Competency "KKJ", Hard Competency/ujian) pakai pola yang sama: definisi → jawaban/attempt → hasil penilaian.

## Fitur Utama (dari `routes/web.php`)

- **KPI Individu** (`/kpi-individu`) — CRUD KPI milik sendiri, upload bukti capaian.
- **Approval KPI** 3 tingkat: Admin (`/kpi-approval`), Atasan 1 (`/atasan/kpi`), Atasan 2 (`/atasan/kpi-persetujuan`).
- **Penilaian Capaian**: atasan menilai capaian (`/atasan/penilaian`), eskalasi approval (`/atasan/penilaian-approval`, `/penilaian-capaian-approval`).
- **KPI Riwayat** (`/kpi-riwayat`) — histori approve/reject/kembalikan.
- **Soft Competency (KKJ)**: setup admin (`/soft-comp`), penilaian peer (`/penilaian-soft-comp`).
- **Hard Competency (ujian)**: setup admin (`/hard-comp`), pengerjaan ujian (`/ujian-hard-comp`) dengan timer 15 menit + autosave per soal.
- **Master Data** (admin): Pegawai, Jabatan, mapping penilai, mapping atasan-karyawan, kenal-karyawan (kelayakan peer review), reset, settings.
- **Laporan**: rekap KPI Individu, gabungan Nilai PAK (KPI + Soft Comp + Hard Comp), export PDF/Excel.
- **Upload file**: maksimal 10 file per submission, validasi MIME + ekstensi + **magic-byte signature** (bukan cuma cek ekstensi), maks 5MB/file, disimpan di `storage/app/public/fileKpiIndividu/`.

## Auth & Role

- Login pakai NIK (`User::username()`), throttle `5/menit` di endpoint login.
- RBAC via middleware `EnsureHasRole` (alias `role:`), dicek per grup route, mis. `middleware('role:admin')` atau `role:user,atasan,admin`.
- **Perhatian**: user dengan role `atasan` harus tetap masuk ke grup `user,atasan,admin` juga, supaya naik jadi atasan tidak mencabut akses self-service sebagai karyawan biasa (ada kasus nyata yang dikomentari di `routes/web.php`).
- Endpoint approval punya throttle terpisah: GET (polling) 120/menit lebih longgar, POST (mutasi) 30/menit lebih ketat — sengaja dipisah agar polling tidak menghabiskan kuota mutasi.

## Pola Arsitektur yang Perlu Diketahui

- **Service class** (`app/Services/`) menampung logika kalkulasi/bisnis di luar controller, di-inject via constructor DI. Contoh: `KpiScoreCalculator::hitungTotalKaryawan()` / `hitungSatuKpi()`.
- **Form Request** untuk validasi (`app/Http/Requests/`), trait bersama di `Requests/Concerns/` (mis. `ValidatesFileSignature`).
- **Locking**: `lockForUpdate()` + DB transaction dipakai untuk cegah race condition saat cek batas bobot KPI pada create/update bersamaan (`KpiIndividuController::store()`), dites eksplisit di `tests/Feature/KpiApprovalRaceTest.php`.
- **Edit-lock guard**: KPI/capaian yang sudah masuk/lewat tahap review tidak bisa diedit sendiri oleh pemiliknya, dicek lewat `status_approval`/`status_penilaian` — mencegah manipulasi data yang sudah dinilai.
- Banyak komentar inline berbahasa Indonesia menjelaskan **kenapa**, bukan cuma **apa** — baca komentar di `routes/web.php` dan `KpiIndividuController` sebelum ubah logika approval/lock.

## Testing

```bash
php artisan test
```

Test penting untuk dipahami alur bisnis:
- `tests/Feature/KpiApprovalTest.php`, `KpiApprovalRaceTest.php` — alur approval + race condition.
- `tests/Feature/KpiEditSetelahDinilaiTest.php` — guard edit setelah dinilai.
- `tests/Feature/KpiUploadCapaianTest.php` — upload bukti.
- `tests/Feature/SoftKkjScoreCalculatorTest.php`, `PenilaianSoftCompTest.php` — soft competency.
- `tests/Feature/SesiUjianHardTest.php`, `SoalHardCompTest.php` — hard competency/ujian.
- `tests/Unit/KpiScoreCalculatorTest.php`, `OutlierCalculatorTest.php` — kalkulasi skor.

## Urutan Baca yang Disarankan untuk Onboarding

1. `.env.example` (komentar arsitektur) → `routes/web.php` (peta fitur lengkap + komentar "kenapa").
2. `app/Models/KpiIndividu.php` + migration terkait.
3. `app/Http/Controllers/KpiIndividuController.php` — contoh paling representatif: model, service, form request, upload file, locking.
4. `app/Services/KpiScoreCalculator.php`.
5. `tests/Feature/KpiApprovalTest.php` dan `KpiApprovalRaceTest.php`.
6. (Opsional, referensi historis) file PHP lama di root repo yang disebut di docblock `Port <file>.php` pada controller.
