# Todo List Fase Coding — Migrasi Laravel (Sistem PAK)

Turunan konkret dari dokumen desain arsitektur: `C:\Users\User-AP\.claude\plans\tambahkan-prompt-integrasi-reactive-lynx.md`

Aturan kerja untuk tiap fase (dari dokumen desain, jangan dilanggar):
- Satu fase harus **live dipakai user nyata** sebelum fase berikutnya dimulai — jangan coding semua modul sekaligus lalu switch di akhir (godaan big-bang rewrite).
- Begitu satu modul pindah ke Laravel, versi PHP lama untuk modul itu **dinonaktifkan**, bukan dibiarkan jalan paralel menulis ke tabel yang sama.
- Jangan hapus kode PHP lama sampai Fase 5 — selalu simpan jalur rollback cepat.
- Model Eloquent dibuat **just-in-time** per fase, jangan bikin 54 model sekaligus di depan.

---

## Fase 0 — Foundation

### Setup dasar
- [x] Install Composer
- [x] `composer create-project laravel/laravel laravel-pak` di dalam folder project
- [x] Docker Compose MySQL untuk dev lokal (`laravel-pak/docker-compose.yml`), `.env` dikonfigurasi — **kredensial produksi masih TODO**, tunggu akses `dbcon.php` server
- [x] Auth manual custom (bukan Breeze/Fortify) — sesuai kebutuhan RBAC berbasis NIK, bukan email
- [x] Jalankan `php artisan serve`, terverifikasi HTTP 200 dengan DB Docker tersambung

### Audit database produksi (blocking sebelum lanjut migration modul lain — TIDAK blocking untuk Fase 1 karena skemanya independen)
- [ ] Cek `SELECT COUNT(*)` untuk tiap pasangan tabel legacy vs "2" (`pegawai` vs `pegawai2`, `jabatan` vs `jabatan2`, dst) — tentukan mana yang aktif dipakai — **butuh akses server produksi, belum bisa dikerjakan dari sini**
- [ ] Cek `information_schema` untuk FK yang masih mengarah ke tabel legacy
- [ ] Verifikasi status tabel bermasalah: `penilaian_hard` vs `penilaianHard` vs `penilaianhard`, `proses_penilaian2` vs `prosespenilaian2` — dead table atau aktif?
- [ ] Dokumentasikan hasil audit (tabel mana yang di-drop, mana yang jadi sumber kebenaran) sebelum bikin migration pertama untuk modul SKI/Hard/Soft (Fase 2-4)

### Middleware & RBAC sentral
- [x] Buat migration tabel `users` (skema baru bersih: nik, nama, jabatan, departemen, akses, password_migrated)
- [x] Middleware `auth` bawaan Laravel dipakai untuk EnsureAuthenticated
- [x] Buat middleware `EnsureHasRole` (alias `role:admin,user,ver`) — RBAC sentral menggantikan pola `if($_SESSION['akses']==...)` lama
- [x] Test middleware: role salah ditolak 404 (guard kepemilikan di controller) dan `role:` middleware di route group — terverifikasi user lain dapat 404 saat akses KPI bukan miliknya
- [x] Registrasi middleware alias di `bootstrap/app.php` (Laravel 12 style)

### Auth & password migration
- [x] Buat `LoginController` (nik + password, bukan email) — bandingkan ke pola lama `confirm_login.php`
- [x] Implementasi strategi re-hash password: cek `password_migrated`, kalau `false` cocokkan `md5()` lalu re-hash ke `Hash::make()`
- [x] Kolom `password_migrated` sudah ada di migration `users`
- [x] Test login end-to-end dengan user seeder (`DevUserSeeder`, password_migrated=true karena data baru) — **belum dites dengan hash md5() asli dari data migrasi produksi** (menyusul saat audit/migrasi data pegawai2 asli)

### Infrastruktur coexistence
- [ ] Setup reverse proxy (Nginx) atau subdomain terpisah untuk Laravel — ditunda sampai mendekati deploy staging/production
- [ ] Tambahkan link navigasi silang manual di app lama

**Kriteria selesai Fase 0**: Login staging berhasil di Laravel ✅ (dev lokal), middleware role terverifikasi menolak akses salah ✅, app lama tidak terganggu ✅ (tidak disentuh sama sekali). **Belum selesai**: audit tabel legacy/dead (butuh akses produksi), reverse proxy/coexistence infra (ditunda ke fase deploy).

---

## Fase 1 — Modul KPI Individu / SKI Karyawan (Pilot)

Referensi kode lama: `ski_karyawan.php`, `fungsiKpiIndividu.php`, `getKpiIndividu.php`, `simpanKpiIndividu.php`, `uploadCapaianKuartal.php`, `getDetailKpiIndividu.php`, `getBoundaryIndicator.php`, `hapusKpiIndividu.php`, skema `sql/create_kpi_individu.sql`, `sql/seed_boundary_indicator.sql`.

- [x] Port `sql/create_kpi_individu.sql` → Laravel migration (`kpi_individu`, `kpi_capaian_kuartal`, `boundary_indicator`, `boundary_indicator_karyawan`)
- [x] Port `sql/seed_boundary_indicator.sql` → Laravel seeder `BoundaryIndicatorSeeder` (3 nama asli + 6 placeholder `TODO`, masih perlu dikonfirmasi product owner sebelum seed produksi)
- [x] Buat Model: `KpiIndividu`, `KpiCapaianKuartal`, `BoundaryIndicator`, `BoundaryIndicatorKaryawan` (dengan relasi `hasMany`/`belongsTo`, scope `aktif()`/`untukKaryawanPeriode()`)
- [x] Buat `app/Services/KpiScoreCalculator.php` — port `hitungAchievement()`, `hitungKontribusi()`, `hitungTotalKaryawan()`, `warnaSegmen()` dari `fungsiKpiIndividu.php`
- [x] Buat Form Request: `SimpanKpiIndividuRequest`, `UploadCapaianKuartalRequest` (validasi sama persis pola native: enum tipe_kpi/tipe_validitas, bobot 0-100, persentase 0-100, file max 5MB mimes tertentu)
- [x] Buat `KpiIndividuController`: index, data (JSON list), show (JSON detail), store, destroy, uploadCapaian — guard kepemilikan via `karyawan_id` dari `auth()->user()->nik`, BUKAN dari input client
- [x] Upload capaian digabung ke `KpiIndividuController::uploadCapaian` (bukan controller terpisah) — upsert via `updateOrCreate` menggantikan `ON DUPLICATE KEY`
- [x] Buat `BoundaryIndicatorController`: data (JSON list + status per karyawan via LEFT JOIN semantik `with()`)
- [x] Setup Laravel Filesystem: disk `public` (`storage/app/public/fileKpiIndividu/`) + `storage:link`, pola nama file sama: `{tahun}_{nik}_{kpi_id}_{kuartal}.{ext}`
- [x] Buat view: card info karyawan (avatar inisial fallback), tab Target Kinerja/Target Wajib, progress bar 4 segmen — Blade + vanilla JS/fetch (bukan Alpine/Inertia, cukup untuk pilot; keputusan stack UI final masih bisa direvisi di fase berikutnya)
- [x] Modal "Lihat Detail" (read-only), modal "Isi KPI" (form + tombol "Tambah KPI" baru), modal "Upload Capaian Kuartal" (XHR progress bar upload)
- [x] Realtime update progress bar & total tanpa reload — response `uploadCapaian` langsung dipakai re-render row + footer via JS, tanpa full refetch
- [x] Tes end-to-end via curl: create KPI → upload Q1=35 (achievement 35, kontribusi 14) → upload Q2=90 (achievement 62.5, kontribusi 25, Q3/Q4 null tidak dihitung sebagai 0) — formula terverifikasi benar
- [x] Tes keamanan: user kedua mencoba akses/upload ke KPI id=1 (bukan miliknya) → 404 di kedua endpoint, guard kepemilikan berfungsi
- [ ] Deploy ke staging, uji dengan user nyata minimal 1 kuartal — **menyusul, butuh keputusan hosting/staging**
- [ ] **Nonaktifkan versi PHP lama** (`ski_karyawan.php` dkk) — ditunda sampai rollout staging/produksi nyata, dev lokal saat ini tidak memengaruhi app lama

**Kriteria selesai Fase 1**: Modul dipakai user nyata 1 siklus kuartal penuh di Laravel, versi PHP lama dinonaktifkan. **Progres saat ini**: implementasi + testing lokal selesai dan terverifikasi (CRUD, formula kalkulasi, guard IDOR); rollout staging/produksi dengan user nyata belum dimulai.

---

## Fase 2 — Modul SKI Utama

Referensi kode lama: `soal_ski_create.php`, `master_soal_ski.php`, `standard_ski.php`, `standard_ski_edit.php`, `upload_ski.php`, `upload_kewajiban*.php`, `hasilNilai_ski.php`, `raportus.php`/`raportAdmin.php`, `detailNilai_ski.php`, `verifikasi_ski.php`, `app_ski.php`/`app_ski_sdm.php`.

- [x] Audit skema SKI — **didummy-kan** via `ASUMSI-SKEMA-PRODUKSI.md` (tidak ada akses produksi), asumsi `soal_ski2`/`standarpeg_ski2`/`jawaban_ski2` "menang" dipakai sebagai basis konsolidasi
- [x] **Irisan 1 (selesai + teruji)**: Migration skema konsolidasi `tipe_ski`, `soal_ski`, `jawaban_ski`, `standarpeg_ski` (nama singular bersih, FK antar tabel, tanpa suffix `2`/legacy)
- [x] Model: `TipeSki`, `SoalSki`, `JawabanSki`, `StandarPegSki` dengan relasi `hasMany`/`belongsTo` + scope
- [x] Seeder dummy: `SkiMasterDummySeeder` (1 soal Target Kinerja + 4 opsi jawaban skala 1-4 + 1 standar assignment)
- [x] Controller + view: `MasterSoalSkiController` — CRUD soal, generate/replace 4 jawaban skala sekaligus (port `jawab_ski_user.php` act=simpanJawaban), guard role admin
- [x] Controller + view: `StandarSkiController` — assign soal ke pegawai (store), approve/unapprove per NIK+periode (port `soal_ski_user.php` act=app/unapp), guard role admin
- [x] Tes end-to-end via curl: create soal dummy → lihat data → approve standar (app 'n'→'y') → verifikasi
- [x] Tes keamanan: user non-admin coba akses `master-soal/data` → HTTP 403 (middleware `role:admin` bekerja)
- [x] **CATATAN**: approval standar SKI (Irisan 1) masih di-gate ke role `admin` sebagai representasi sementara "atasan". Dengan `menilai_ski` sekarang ada (Irisan 2), **masih perlu kerja lanjutan** untuk mengganti guard dari `role:admin` ke "apakah user ini adalah `approver`/`penilai` di `menilai_ski` untuk NIK yang bersangkutan" — belum dilakukan, dicatat sebagai technical debt kecil untuk irisan berikutnya.
- [x] **Irisan 2 (selesai + teruji)**: Migration + Model `menilai_ski` (nikmenilai, penilai, approver, periode) — assignment siapa menilai siapa per periode
- [x] `SimpanMenilaiSkiRequest` — 3 validasi bisnis custom via `withValidator()`: (a) duplikasi penilai, (b) tidak boleh menilai diri sendiri, (c) satu assignment per NIK per periode (unique), (d) rate-limit maksimal 10x jadi penilai/approver per periode (port query `UNION ALL` dari `menilai_ski_add.php`)
- [x] `MenilaiSkiController`: index, data (JOIN nama dari `users`), `getOpsiPenilai` (penyederhanaan: filter departemen saja, bukan jabatan struktural berjenjang — keterbatasan skema `users` saat ini), store, update, destroy — guard role admin
- [x] View Blade + seeder dummy (1 assignment: user biasa dinilai admin)
- [x] Tes end-to-end via curl, 7 skenario dari plan **semua lolos**: data dummy tampil, penilai duplikat ditolak (422), self-assign ditolak (422), assignment ganda di periode sama ditolak (422), user non-admin diblok (403), create→update→delete berhasil
- [ ] **Fitur "Generate Penilai" otomatis** (`lib_generate_penilai.php`, `generate_penilai.php`, `generate_penilai_bulk.php`, `generate_penilai_bulk_dry.php`) — **sengaja ditunda**, di luar scope Irisan 2, jadi irisan terpisah jika dibutuhkan
- [ ] **Irisan 3 (belum dikerjakan)**: Controller + view Upload evidence/kewajiban (replikasi `upload_ski.php`, `upload_skidetail.php`, `uploadJawaban_ski.php`/`uploadJawaban_ski2.php`) — Laravel Filesystem utk evidence Target Kinerja & Target Wajib
- [ ] **Irisan 4 (belum dikerjakan)**: Migration + Controller Proses Penilaian SKI (`penilaian_ski`, `penilaiandetail_ski`) + Verifikasi SDM (`verifikasi_ski.php`, `verifikasi_nilai_ski.php`) + agregat hasil (`proses_penilaian_ski2`)
- [ ] **Irisan 5 (belum dikerjakan)**: Service replikasi logic `vw_hasilnilai_ski` sebagai query builder/Eloquent scope (bukan SQL view), Controller + view Hasil Penilaian SKI per kuartal
- [ ] **Irisan 6 (belum dikerjakan)**: Implementasi export PDF asli (raport SKI) — pasang `barryvdh/laravel-dompdf`, ganti trik HTML lama
- [ ] **Irisan 7 (belum dikerjakan)**: Implementasi export Excel asli — pasang `maatwebsite/excel`, ganti trik `Content-Type: xls`
- [ ] Regression check: bandingkan output export baru vs lama untuk data yang sama, pastikan angka cocok
- [ ] Deploy ke staging, uji 1 siklus penuh (Master Soal → Standar → Proses Penilaian → Hasil → Raport) untuk 1 departemen pilot
- [ ] Rollout penuh, **nonaktifkan versi PHP lama modul SKI**

**Kriteria selesai Fase 2**: 1 siklus penuh berjalan mulus di 1 departemen pilot sebelum full rollout, export PDF/Excel asli tervalidasi cocok dengan data lama. **Progres saat ini**: irisan 1-2 dari 7 selesai (Master Soal + Standar + Approval dasar, Assignment Penilai), 5 irisan tersisa (upload evidence, proses penilaian, verifikasi, hasil nilai, export) belum dikerjakan.

---

## Fase 3 — Hard Competency

Referensi kode lama: `master_soalhard.php`, `standard_kkj*.php` (cek juga apakah Hard punya standar sendiri), `penilaian_adminHard.php`, `prosesNilai1Hard.php`, `hasilNilaiHard.php`, `hasilNilaiHarddownloadExport.php`, `detailNilaiHard.php`.

- [ ] **Audit wajib**: resolusi final varian tabel `penilaian_hard`/`penilaianHard`/`penilaianhard` di 14 file terdampak — tentukan satu nama final
- [ ] Cek apakah Hard Competency juga pakai kolom wide (`penilai1..penilaiN`) seperti Soft — kalau ya, masuk scope normalisasi `penilaian_detail` juga di fase ini (bukan ditunda ke Fase 4)
- [ ] Migration skema Hard konsolidasi
- [ ] Model: `SoalHard`, `StandarHard`, `PenilaianHard`, `PenilaianDetailHard`, `ProsesPenilaianHard`
- [ ] Service: `HardScoreCalculator` (cek dulu apakah logicnya beda dari Soft/KKJ atau sama)
- [ ] Controller + view: Master Soal & Jawaban Hard
- [ ] Controller + view: Proses Penilaian Hard
- [ ] Controller + view: Hasil Penilaian Hard + export asli
- [ ] Dokumentasikan keputusan dead table (tabel mana yang di-drop, dengan bukti verifikasi produksi)
- [ ] Deploy staging, uji 1 siklus penuh
- [ ] Rollout, **nonaktifkan versi PHP lama modul Hard**

**Kriteria selesai Fase 3**: sama seperti Fase 2 + dokumentasi keputusan dead table.

---

## Fase 4 — Soft Competency (KKJ) — Paling Kompleks

Referensi kode lama: `fungsiNilai.php`, `filterOutlier.php`, `master_soal.php`, `standard_kkj.php`, `penilaian_admin.php`, `prosesNilai1.php`, `hasilNilai.php`, `hasilNilaidownloadExport.php`, view `vw_hasilnilai`.

- [ ] **BLOCKING**: review aturan bisnis fallback `±2` (saat IQR=0) di `filterOutlier.php` bersama stakeholder domain (atasan/SDM) — dapatkan jawaban tertulis kenapa angka itu dipilih, apakah pernah divalidasi. Jangan lanjut ke Service class final sebelum ini selesai.
- [ ] Desain tabel `penilaian_detail(id, nik, modul, periode, soal_id, penilai_ke, penilai_nik, nilai, created_at)` — migration
- [ ] Script migrasi data one-time: UNPIVOT kolom wide `penilai1..penilai8` (dan varian Hard kalau ada dari Fase 3) → baris `penilaian_detail`, skip nilai null/kosong/≤0 (ikuti filter existing di `hitungRataTanpaOutlier`)
- [ ] Buat `Services/OutlierCalculator.php` — port `hitungRataTanpaOutlier()` **dengan unit test** (test kasus: n<4, n>=4, IQR=0 fallback, nilai null/kosong di-skip)
- [ ] Buat `Services/SoftKkjScoreCalculator.php` — port `hitungSoftKKJ()`, baca dari `penilaian_detail` (bukan kolom wide), **dengan unit test**
- [ ] Regression test: jalankan kalkulasi Laravel vs hasil PHP lama untuk data historis riil, cocokkan angka, dokumentasikan selisih (jika ada) dan penjelasannya
- [ ] Migration skema Soft/KKJ konsolidasi lainnya (`soal`, `jawaban`, `tipe`, `standarpeg2`, dst — audit dulu)
- [ ] Model + Controller + view: Master Soal & Jawaban KKJ
- [ ] Model + Controller + view: Standar KKJ
- [ ] Model + Controller + view: Proses Penilaian (assignment penilai, mirip pola `menilai_ski` tapi utk Soft)
- [ ] Model + Controller + view: Hasil Penilaian + export asli
- [ ] Deploy staging, uji 1 siklus penuh, bandingkan hasil dengan periode sebelumnya di sistem lama
- [ ] Rollout, **nonaktifkan versi PHP lama modul Soft/KKJ**

**Kriteria selesai Fase 4**: aturan outlier sudah direview & terdokumentasi tertulis dari stakeholder, hasil kalkulasi Laravel vs PHP lama cocok pada data historis riil (atau selisih terjelaskan).

---

## Fase 5 — Retire Aplikasi Lama

- [ ] Pastikan semua modul (KPI Individu, SKI, Hard, Soft) sudah berjalan penuh di Laravel minimal 1 periode penilaian
- [ ] Migrasi sisa data master (`pegawai`, `jabatan`, `departemen`, `setting`) sepenuhnya ke Laravel sebagai satu-satunya sumber kebenaran
- [ ] Redirect/matikan seluruh routing ke `index.php` lama (atau alihkan domain/proxy sepenuhnya ke Laravel)
- [ ] Backup arsip final kode PHP lama (jangan hapus, simpan sebagai referensi historis)
- [ ] Sign-off eksplisit dari atasan sebelum shutdown final
- [ ] Dekomisioning: nonaktifkan reverse proxy dual-routing, matikan environment app lama jika terpisah

**Kriteria selesai Fase 5**: tidak ada traffic produksi ke path lama selama minimal 1 periode penilaian penuh berjalan mulus di Laravel.

---

## Catatan Lintas Fase

- Setiap fase: tulis unit test minimal untuk Service class kalkulasi nilai (bukan wajib 100% coverage, tapi kalkulasi bisnis kritis harus tertest).
- Setiap migration yang menyentuh tabel yang masih dipakai PHP lama: pastikan backward-compatible (kolom baru nullable, jangan rename/drop kolom yang masih dipakai) sampai modul itu di-retire.
- Update dokumen desain (`tambahkan-prompt-integrasi-reactive-lynx.md`) kalau ada keputusan arsitektur yang berubah di tengah jalan — jangan biarkan dokumen basi.
