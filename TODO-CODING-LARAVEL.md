# Todo List Fase Coding — Migrasi Laravel (Sistem PAK)

> Satu-satunya dokumen kerja untuk migrasi ini — dulu terpecah jadi 3 file
> (`LANGKAH-SELANJUTNYA.md`, `ASUMSI-SKEMA-PRODUKSI.md`), digabung ke sini supaya tidak ada
> sumber ganda yang bisa saling bertentangan. Isi lama kedua file itu ada di bagian
> ["Panduan Kerja & Riwayat Keputusan"](#panduan-kerja--riwayat-keputusan-arsip) dan
> ["Lampiran: Asumsi Skema Database Produksi"](#lampiran-asumsi-skema-database-produksi-belum-terverifikasi)
> di bawah. Dokumen terpisah [SIAPA-MENILAI-SIAPA.md](SIAPA-MENILAI-SIAPA.md) tetap berdiri
> sendiri — isinya penjelasan 1 fitur spesifik (eligibility penilai Soft Comp) untuk audiens
> non-teknis, bukan checklist fase.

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

> **[DIHAPUS]** Modul SKI (seluruh Fase 2 di bawah ini) sudah **dihapus total** dari kode
> (kontroler, model, route, view, request, service, export) per keputusan user: fungsinya
> sudah digantikan sepenuhnya oleh KPI Individu yang sekarang berjalan. **Tabel database SKI
> TIDAK di-drop** — data histori review lama tetap ada di DB, hanya tidak ada lagi jalur
> UI/route ke situ. Detail penghapusan: lihat "Irisan F" di bawah Fase 5. Catatan Fase 2 di
> bawah ini dibiarkan sbg arsip histori (apa yang pernah dibangun), bukan status kerja aktif.

Referensi kode lama: `soal_ski_create.php`, `master_soal_ski.php`, `standard_ski.php`, `standard_ski_edit.php`, `upload_ski.php`, `upload_kewajiban*.php`, `hasilNilai_ski.php`, `raportus.php`/`raportAdmin.php`, `detailNilai_ski.php`, `verifikasi_ski.php`, `app_ski.php`/`app_ski_sdm.php`.

- [x] Audit skema SKI — **didummy-kan** via lampiran ["Asumsi Skema Database Produksi"](#lampiran-asumsi-skema-database-produksi-belum-terverifikasi) di bawah (tidak ada akses produksi), asumsi `soal_ski2`/`standarpeg_ski2`/`jawaban_ski2` "menang" dipakai sebagai basis konsolidasi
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
- [x] ~~Fitur "Generate Penilai" otomatis (SKI)~~ — **tidak relevan lagi**: modul SKI sudah dihapus total, digantikan KPI Individu (lihat Irisan F). Padanannya utk Soft Comp sudah dibangun di Irisan E/G (`softcomp:generate-penilai`).
- [x] **Irisan 3 (selesai + teruji)**: Migration `ski_evidence` (konsolidasi `jawab_ski_pegawai`+`jawab_ski_kewajiban` lama, kolom `nik` nullable membedakan Target Kinerja per-orang vs Target Wajib shared) + kolom `penjelasan` baru di `standarpeg_ski` (konsolidasi dari `jawab_ski_pegawai2` lama)
- [x] `UploadEvidenceSkiRequest` — validasi mimes pdf/xls/xlsx sesuai validasi nyata kode lama (bukan daftar `$allowTypes` yang ternyata tak dipakai penuh), max 33MB
- [x] `SkiEvidenceController`: dataSoal (list soal+status+jumlah evidence), evidenceList, store (guard: upload Target Kinerja hanya boleh kalau `StandarPegSki.app='y'`), destroy (guard kepemilikan NIK utk Target Kinerja, role admin utk Target Wajib shared), simpanPenjelasan — route `role:user,admin` (BUKAN admin-only, ini modul karyawan)
- [x] View `ski/upload/index.blade.php` — pola sama seperti KPI Individu (XHR progress bar upload), pakai `error-helper.js` yang sudah dibangun
- [x] Tes end-to-end via curl, 6 skenario dari plan **semua lolos**: upload ke soal approved berhasil; upload ke soal belum approve ditolak (422, pesan jelas); admin coba hapus evidence Target Kinerja bukan miliknya ditolak (403); update penjelasan tersimpan & terverifikasi; hapus evidence miliki sendiri berhasil; file fisik ikut terhapus dari storage (diverifikasi via `Storage::disk('public')->exists()`)
- [x] **Perbaikan tambahan**: ditemukan NIK dummy di seluruh seeder (`DevUserSeeder`, `KpiIndividuDummySeeder`, `SkiMasterDummySeeder`, `UserFactory`) memakai format angka polos, padahal NIK pegawai asli berformat `TP1`+angka (mis. `TP18366`). Sudah diperbaiki di semua seeder sebelum Irisan 3 dimulai — regenerasi `migrate:fresh --seed` dan re-verifikasi login sukses dengan format baru.
- [x] **Irisan 4a (selesai + teruji)**: Migration `penilaian_ski` + `penilaian_detail_ski` (nama snake_case baru utk tabel detail, port dari `penilaiandetail_ski` lama) — alur PENILAI: lihat tugas → mulai sesi → isi jawaban per soal → submit final
- [x] **Perubahan desain disengaja dari kode lama** (dikonfirmasi user sebelum coding): (a) upsert per soal via `updateOrCreate(penilaian_ski_id+soal_ski_id)` menggantikan pola delete-all+reinsert yang rapuh di `entri_ski.php` lama (bergantung trik DOM tab tersembunyi); (b) `firstOrCreate` saat mulai sesi mencegah duplikat kalau tombol diklik 2x (celah nyata di `entri_ski.php` act=nilai lama); (c) radio button native (bukan checkbox+validasi JS `cek()`) utk single-select jawaban; (d) guard kepemilikan eksplisit `nikpenilai=auth()->nik` di semua endpoint (tidak ada di kode lama sama sekali)
- [x] `PenilaianSkiController`: dataTugas (join `menilai_ski`+hitung evidence vs standar, port query gabungan `penilaian_ski.php`), mulai (guard: tidak boleh nilai diri sendiri, harus ditugaskan di `menilai_ski`, evidence harus lengkap dulu), dataSoal, simpanJawaban (guard `tersimpan != 'y'`), submitFinal (port `selesai_ski.php`: validasi jumlah soal terjawab harus PERSIS sama dengan jumlah standar) — route `role:user,admin`
- [x] `SimpanJawabanPenilaianRequest` — validasi kontekstual: jawaban yang dipilih harus opsi milik soal yang dimaksud, soal harus termasuk standar pegawai yang sedang dinilai di sesi itu
- [x] Tes end-to-end via curl, 8 skenario dari plan **semua lolos**: gating evidence (siap_dinilai false→true saat evidence cukup); mulai sesi 2x tidak duplikat (`idpenilaian` sama); get data soal; upsert jawaban (ganti jawaban soal yang sama tetap 1 baris DB, diverifikasi count); submit final sebelum lengkap ditolak (422, pesan jelas jumlah soal terjawab); submit final setelah lengkap berhasil; edit jawaban setelah final ditolak (422); user lain akses sesi bukan miliknya ditolak (403 di endpoint show & soal)
- [x] **Irisan 4b (selesai + teruji)**: Verifikasi SDM/Approver (`verifikasi_ski.php`, `lihatSoal_ski2.php`, `verifikasi_nilai_ski.php`) + kalkulasi agregat baru `hasil_penilaian_ski` (pengganti `proses_penilaian_ski2`)
- [x] **Temuan penting yang menyederhanakan desain**: `menilai_ski` unique per `nikmenilai+periode` berarti tiap pegawai hanya punya TEPAT SATU penilai + PALING BANYAK SATU approver per periode. Logic agregat kode lama (`GROUP_CONCAT(nikpenilai)` lalu ambil elemen pertama `$data[0]`) adalah defensive code untuk skema multi-penilai yang **tidak mungkin terjadi** di skema ini — Laravel tidak mereplikasi kerumitan itu, agregat langsung dihitung dari satu-satunya sesi penilai yang ada.
- [x] Migration `hasil_penilaian_ski` (tabel baru, snake_case, bukan port nama `proses_penilaian_ski2`) — 1 baris per soal per nik+periode+quarter, di-hapus+insert ulang (bukan diakumulasi) tiap kali verifikasi disimpan, sama seperti pola `DELETE ... WHERE periode=... nik=...` di kode lama tapi tanpa kerumitan multi-penilai
- [x] `VerifikasiSkiController`: dataKaryawan (daftar pegawai yang approver login berhak verifikasi, port query `menilai_ski WHERE approver=...`), dataSoal (guard: approver harus cocok DAN sesi penilai harus `tersimpan='y'`; gabungan `lihatSoal_ski2.php`+`jawaban_penilaian.php`, `penjelasan` dari `standarpeg_ski` bukan tabel evidence terpisah), simpanKoreksi (upsert per soal, bukan delete-all+reinsert), verifikasi (kunci `verifikasi='y'`+`verifikator`+`tgl_verifikasi`, lalu hitung ulang `hasil_penilaian_ski` dalam DB transaction) — route `role:user,admin`, guard kepemilikan eksplisit via `menilai_ski.approver = auth()->nik` di SETIAP endpoint (kode lama hanya scope di query dropdown awal, endpoint lain tidak cek ulang)
- [x] Seeder: tambah user dummy `TP19002` (approver/SDM, terpisah dari penilai `TP19001` karena `penilai != approver` adalah aturan bisnis wajib di `SimpanMenilaiSkiRequest`), `SkiMasterDummySeeder` diupdate assign approver, `PenilaianSkiDummySeeder` diperluas membuat 1 sesi `penilaian_ski` yang sudah `tersimpan='y'` (final) supaya modul verifikasi bisa langsung diuji tanpa alur penilai manual
- [x] Tes end-to-end via curl, 8 skenario dari plan **semua lolos**: approver melihat daftar karyawan siap diverifikasi; lihat data soal+jawaban existing+penjelasan; sesi yang belum `tersimpan='y'` ditolak verifikasi (422, pesan jelas); koreksi jawaban ter-upsert (row count tetap 1, bobot berubah 3→4, diverifikasi langsung ke DB); verifikasi tanpa centang "Terverifikasi" ditolak (422); verifikasi dengan centang berhasil dan `hasil_penilaian_ski` terisi sesuai jawaban final (termasuk yang dikoreksi); verifikasi ulang tidak menduplikasi baris agregat (masih 1 baris); user yang bukan approver (pegawai yang dinilai sendiri) akses endpoint verifikasi ditolak (403)
- [x] **Irisan 5 (selesai + teruji)**: Hasil Penilaian SKI per kuartal (`hasilNilai_ski.php`, `hasilNilaiDownload_ski.php`, `detailNilai_ski.php`). `vw_hasilnilai_ski` (SQL view lama, definisi tidak ditemukan di kode) diganti `Services/HasilPenilaianSkiQuery.php` -- Eloquent query builder yang membaca `hasil_penilaian_ski` (tabel dari Irisan 4b) + join `User`, bukan SQL view baru
- [x] `HasilPenilaianSkiQuery`: `rekapPerPegawai()` (rekap Q1-Q4 + rata2 per pegawai, pivot di PHP bukan SQL `CASE WHEN`), `rataRataPerKuartal()` (drill-down rata2 per kuartal + rata2 tahunan utk 1 pegawai), `detailPerSoal()` (rincian nilai per soal utk 1 pegawai+periode+kuartal)
- [x] `HasilPenilaianSkiController` (route `role:admin`, laporan rekap lintas-pegawai) + view `ski/hasil/index.blade.php` (tabel rekap + panel drill-down inline, pola sama seperti `ski/verifikasi`)
- [x] **Penyederhanaan dari kode lama**: filter departemen pakai kolom teks `users.departemen` langsung (bukan JOIN tabel `departemen2` terpisah), konsisten dengan penyederhanaan yang sama di `MenilaiSkiController::getOpsiPenilai` (Irisan 2)
- [x] **Update 26 Agustus 2026**: `raportus.php`/`raportAdmin.php`/`hasilPAK.php` (raport PAK
  gabungan) yang dulu ditunda di sini sekarang SUDAH DIBANGUN — lihat "Laporan Penilaian
  Gabungan (PAK)" di bawah Fase 4, dibuat setelah Fase 3 & 4 selesai sesuai rencana semula.
  Export PDF/Excel asli tetap Irisan 6/7 terpisah (di atas, khusus modul SKI/KPI Individu)
- [x] Tes end-to-end via curl, 6 skenario dari plan **semua lolos**: rekap per pegawai menampilkan Q1 sesuai hasil verifikasi Irisan 4b (Q2-Q4 kosong/0); detail per kuartal menampilkan rata2 kuartal + rata2 tahunan; detail per soal menampilkan rincian sesuai bobot final; kuartal tanpa data mengembalikan array kosong (bukan error); user non-admin ditolak (403); filter departemen SDM vs departemen lain menghasilkan data yang konsisten (muncul vs kosong)
- [x] **Irisan 6 (selesai + terverifikasi di kode)**: Export PDF asli (raport SKI) — `barryvdh/laravel-dompdf` terpasang di `composer.json`, `HasilPenilaianSkiController::exportPdf()` + view `ski/hasil/pdf.blade.php` sudah ada dan berfungsi, dipakai via tombol "Export PDF" di `ski/hasil/index.blade.php`. Menggantikan trik HTML lama.
- [x] **Irisan 7 (selesai + terverifikasi di kode)**: Export Excel asli — `maatwebsite/excel` terpasang, `HasilPenilaianSkiController::exportExcel()` + `app/Exports/HasilPenilaianSkiExport.php` sudah ada dan berfungsi, dipakai via tombol "Export Excel". Menggantikan trik `Content-Type: xls` lama.
- [ ] Regression check: bandingkan output export baru vs lama untuk data yang sama, pastikan angka cocok
- [ ] Deploy ke staging, uji 1 siklus penuh (Master Soal → Standar → Proses Penilaian → Hasil → Raport) untuk 1 departemen pilot
- [ ] Rollout penuh, **nonaktifkan versi PHP lama modul SKI**

**Kriteria selesai Fase 2**: 1 siklus penuh berjalan mulus di 1 departemen pilot sebelum full rollout, export PDF/Excel asli tervalidasi cocok dengan data lama. **Progres saat ini**: irisan 1-7 selesai penuh (Master Soal+Standar+Approval, Assignment Penilai, Upload Evidence, Proses Penilaian alur Penilai, Verifikasi SDM+agregat, Hasil Penilaian per kuartal, Export PDF/Excel asli) — seluruh alur inti SKI dari input sampai laporan+export sudah bisa dipakai end-to-end. Revamp UI Tailwind untuk seluruh modul KPI+SKI juga sudah selesai (lihat catatan di bawah). Sisa: regression check angka export vs data lama, deploy staging, dan disable PHP lama — ditunda sampai ada akses lingkungan staging/produksi.

**Catatan revamp UI (di luar checklist migrasi fungsional, tapi bagian dari Fase 2)**: Seluruh 12 view modul KPI Individu + SKI (`layouts/app`, `auth/login`, `dashboard`, `kpi/index`, `ski/master-soal/index`, `ski/standar/index`, `ski/menilai/index`, `ski/hasil/index`, `ski/upload/index`, `ski/penilaian/index`, `ski/penilaian/show`, `ski/verifikasi/index`) sudah direvamp dari Bootstrap 5 CDN ke Tailwind CSS v4 (sudah terpasang di project, dipakai penuh via `@vite`). Re-skin visual murni, tidak mengubah route/JS/logic backend.
- **Bug ditemukan+diperbaiki saat build pertama**: `npm run build` ternyata belum pernah benar-benar dijalankan sebelumnya di project ini (`public/build/` tidak ada). Begitu dijalankan, build gagal karena `resources/css/app.css` memakai pola Tailwind v3 (`@apply btn`/`@apply badge`/`@apply alert`/`@apply form-input` merujuk custom class lain di `@layer components`) yang tidak valid lagi di Tailwind v4 — diperbaiki dengan mendeklarasikan `btn`, `badge`, `alert`, `form-input` via `@utility` agar bisa di-`@apply` composable, tanpa mengubah tampilan/output CSS akhir.
- **Verifikasi end-to-end**: `npm run build` sukses, diverifikasi visual via Playwright headless (login, dashboard admin+user, ke-5 view yang direvamp, termasuk cek layout 768px) — semua tampil modern konsisten, tidak ada error console JS, badge/tombol/modal semua berlabel teks jelas sesuai prinsip UI/UX yang ditetapkan.

---

## Fase 3 — Hard Competency

Referensi kode lama: `master_soalhard.php`, `standard_kkj*.php` (cek juga apakah Hard punya standar sendiri), `penilaian_adminHard.php`, `prosesNilai1Hard.php`, `hasilNilaiHard.php`, `hasilNilaiHarddownloadExport.php`, `detailNilaiHard.php`.

### Hasil audit (SELESAI) — ternyata ada DUA subsistem "hard", bukan satu

Dugaan awal di roadmap ini keliru: `penilaian_hard` / `penilaianHard` / `penilaianhard` **bukan** 3 ejaan dari satu tabel, melainkan **dua subsistem berbeda yang tidak saling terhubung**:

| | **A. Ujian** (`penilaian_hard`) | **B. Penilaian rekan** (`penilaianHard`) |
|---|---|---|
| Konsep | Karyawan mengerjakan soal pilihan ganda | Orang lain menilai pegawai |
| Dipakai di | 9 file, UI lengkap & jalan | 5 file |
| Rumus nilai | `SUM(nilai)/100 × 4`, dibatasi maks 4 | rata-rata `penilai1..penilai10` / std × 4 |
| Kondisi | **Hidup** | **Rusak/mati** |

Subsistem B rusak parah: UI pengerjaannya (`soalHard.php`) tidak ada di repo, tabel `standarhard` tidak punya halaman kelola sama sekali, dan `entriHard.php` menulis ke `penilaianhard` (huruf kecil) sementara `selesaiHard.php`/`prosesNilaiHard.php` membaca `penilaianHard` (camelCase) — di MySQL Linux itu dua tabel berbeda. **Keputusan: port subsistem A (Ujian) saja.**

Kolom wide `penilai1..penilaiN` hanya ada di subsistem B, jadi normalisasinya **tidak** masuk scope Fase 3. Hard juga **tidak memakai aturan outlier ±2** sama sekali (dikonfirmasi lewat grep: pemakai `hitungRataTanpaOutlier` semuanya file Soft) — karena itu Fase 3 bisa dituntaskan tanpa menunggu review SDM yang memblokir Fase 4.

### Sisi admin (SELESAI)

- [x] **Audit wajib**: resolusi final varian tabel `penilaian_hard`/`penilaianHard`/`penilaianhard` — lihat tabel di atas
- [x] Cek kolom wide `penilai1..penilaiN` — hanya di subsistem B, di luar scope
- [x] Migration skema Hard: `tipe_hard_comp`, `soal_hard_comp`, `jawaban_hard_comp`, `sesi_ujian_hard`, `jawaban_sesi_hard`
- [x] Model: `TipeHardComp`, `SoalHardComp`, `JawabanHardComp`, `SesiUjianHard`, `JawabanSesiHard` + `HardCompMasterSeeder`
- [x] Service: `HasilHardCompQuery` (rumus + kategori A/B/C/D + status pengerjaan)
- [x] Controller + view: Soal & Set Soal Hard (1 halaman 2 tab, modal Edit gabungan soal + pilihan jawaban dinamis)
- [x] Controller + view: Jadwal Ujian (pakai tabel `settings`, bukan klon `t_setting_nilai`)
- [x] Controller + view: Status Pengerjaan
- [x] Controller + view: Hasil Penilaian Hard + export PDF/Excel asli
- [x] Kartu Hard Competency di dashboard diaktifkan (sebelumnya tile mati "Segera Hadir")

**Bug sistem lama yang sengaja TIDAK ditiru** (didokumentasikan di kode):
1. `jawaban_hard` lama punya DUA kolom nilai (`bobot` & `nilai`); UI admin menulis `bobot`, penilai ujian membaca `nilai` → **soal yang dibuat lewat UI selalu bernilai 0**. Di Laravel cukup satu kolom `nilai`.
2. Kategori nilai memakai `switch($pak){ case ($pak > 3.6 && ...) }` — PHP membandingkan string dengan boolean sehingga **semua baris selalu jadi "A"**. Di Laravel dipakai `match(true)`; sudah diverifikasi 3.8→A, 3.4→B, 3.0→C, 2.5→D.
3. `penilaian_adminHard.php` ("Proses Penilaian Hard") membaca tabel **Soft Comp** (`menilai2`/`penilaian2`) dan tidak menyentuh tabel Hard sama sekali → angkanya selama ini salah. Versi Laravel membaca `sesi_ujian_hard`.
4. Bobot PAK tertulis 20% di satu file dan 10% di file lain; dipakai **10%** mengikuti `hasilPAK.php` yang benar-benar menghitung nilai akhir.

- **Verifikasi end-to-end**: `php artisan migrate`+`db:seed` sukses, `npm run build` sukses, Playwright headless (CRUD soal & set soal, modal Edit tidak menggandakan baris jawaban, jadwal tersimpan & panel status berubah, drill-down hasil, 5 export terunduh sebagai file asli — PDF `%PDF` & XLSX ZIP, bukan HTML palsu, filter langsung terpakai tanpa klik Cari, 768px tanpa overflow, non-admin 403 berbahasa Indonesia, tanpa error console).

### Layar Pengerjaan Ujian oleh Karyawan (selesai + teruji) — Irisan H

- [x] **`SesiUjianHardController`** (`app/Http/Controllers/SesiUjianHardController.php`) — port
  `hardc.php`+`kerja_hard.php`. Endpoint: `index` (daftar set soal + status), `dataTugas` (JSON,
  1 baris per `TipeHardComp` + status sesi karyawan login), `mulai` (firstOrCreate sesi, guard
  jadwal tertutup + soal kosong), `show`, `dataSoal` (JSON soal+opsi+jawaban tersimpan, guard
  kepemilikan `nik = auth()->nik`), `simpanJawaban` (upsert per soal, guard sesi final + waktu
  habis + jawaban-soal cocok), `submitFinal` (guard sudah final, TIDAK mewajibkan semua terjawab
  krn ada batas waktu keras — beda dari Soft Comp). Pola guard & upsert sama persis
  `PenilaianSoftCompController` (dijadikan cetakan, bukan didesain dari nol).
- [x] **Timer & jadwal**: `SesiUjianHard::jadwal()`/`sedangTerbuka()`/`alasanTertutup()`
  diekstrak dari `JadwalUjianHardController` (sebelumnya `private`, duplikasi logika kalau
  ditulis ulang) jadi method statis di model — dipakai bersama controller admin (atur jadwal)
  dan controller karyawan (cek boleh mulai/lanjut ujian). `waktu_akhir` dihitung SEKALI saat
  sesi dibuat (`waktu_mulai + 15 menit`), tidak reset saat reload — timer sisi client
  (`setInterval` hitung mundur dari `waktu_akhir`) auto-submit begitu 0, tapi validasi waktu
  juga dijaga di server (`simpanJawaban` menolak kalau `now() > waktu_akhir`), bukan cuma client.
- [x] **Acak urutan jawaban** dilakukan di JS sisi client (Fisher-Yates sekali saat data soal
  dimuat, bukan di server) — aman krn `nilai` disimpan sbg snapshot per `jawaban_hard_comp_id`
  yang dipilih, bukan bergantung urutan tampil.
- [x] View: `resources/views/hard-comp/kerjakan/index.blade.php` (daftar set soal + status:
  belum/proses/selesai, gerbang jadwal tertutup) dan `.../kerjakan/show.blade.php` (wizard 1
  soal per layar, meniru skeleton `penilaian-soft-comp/show.blade.php` persis — progress bar,
  step dot, layar review sebelum submit final — ditambah timer countdown di header card yang
  tidak ada di versi Soft Comp).
- [x] Dashboard: card ringkasan "HardComp — Tugas Ujian" & menu individu "HardComp" diaktifkan
  (sebelumnya tile mati "Segera Hadir").
- [x] Route baru `role:user,admin` prefix `ujian-hard-comp`, nama `hard-comp.kerjakan.*` (pola
  sama `soft-comp.penilaian.*`: path di luar prefix admin-only `hard-comp`, nama route tetap
  1 keluarga supaya konsisten dgn sub-modul lain).
- [x] Verifikasi: test end-to-end (`RefreshDatabase`) — mulai sesi 2x tidak duplikat, guard
  403 user lain, upsert jawaban (row count tetap), jawaban tidak sesuai soal ditolak (422),
  submit final tervalidasi skor benar (`HasilHardCompQuery` — 2 soal benar dari 5 poin/soal =
  nilai_kkj 0.4, sesuai formula), submit 2x & edit-setelah-final ditolak (422), ujian tertutup
  menolak mulai sesi baru. **Verifikasi visual** via Playwright browser nyata (login user
  `TP03196`, data seed asli 2 tipe/8 soal): index (gerbang tertutup & kandidat terbuka),
  wizard soal (timer berjalan mundur, opsi teracak beda tiap load, progress bar & step dot
  akurat), review, submit final (pesan sukses + redirect), status card berubah jadi "Selesai".
  Data sesi/jadwal hasil verifikasi visual dibersihkan lagi setelahnya (tidak nyampur data dev).
  `php artisan test`: 35 passed, 3 failed pre-existing tidak terkait — tidak ada regresi.

### Permintaan Jam Ujian Khusus + Durasi Default Bisa Diatur (selesai + teruji) — Irisan I

Ditambahkan 2 fitur atas permintaan user: (1) karyawan yang tidak bisa ujian di jam normal
08:00-16:00 bisa mengajukan tanggal+jam yang diinginkan, admin approve/tolak; (2) durasi
per set soal (sebelumnya hardcoded 15 menit) sekarang bisa diatur admin, berlaku global.

- [x] **Durasi bisa diatur**: `SesiUjianHard::DURASI_MENIT` (constant) diganti method
  `durasiMenit()` yang baca `Setting::get('hard_durasi_menit', '15')` — pola persis
  `jadwal()` yang sudah ada. Field baru "Durasi per Set Soal (menit)" di halaman Jadwal
  Ujian (`hard-comp/jadwal/index.blade.php`), disimpan lewat `JadwalUjianHardController::
  simpan()`. Semua 5 tempat yang sebelumnya baca constant lama (controller, dashboard,
  panel status jadwal, card & dialog konfirmasi di layar karyawan) diperbarui baca method
  baru. Dites: ubah durasi TIDAK mempengaruhi sesi yang sudah berjalan (waktu_akhir sudah
  snapshot saat sesi dibuat), cuma berlaku ke sesi baru.
- [x] **Tabel baru `permintaan_waktu_hard`** (model `PermintaanWaktuHard`) — 1 baris = 1
  pengajuan (nik, tanggal tunggal, jam_mulai/jam_selesai sbg string `H:i` bukan kolom time
  MySQL, konsisten dgn `jam_awal`/`jam_akhir` di `Setting`, alasan, status
  menunggu/disetujui/ditolak, catatan_admin, diproses_oleh). Unique `(nik, tanggal)` — 1
  karyawan cuma 1 pengajuan aktif per tanggal.
- [x] Method kunci `PermintaanWaktuHard::approvedUntukSekarang($nik)` — query at-request-time
  (bukan flag yang disimpan), otomatis "expired" begitu jam berlalu tanpa perlu job/cron
  pembersih, sesuai keputusan user.
- [x] `SesiUjianHard::sedangTerbuka()`/`alasanTertutup()` di-widen terima optional `$nik` —
  kalau diisi dan `approvedUntukSekarang($nik)` true, jendela jam normal dilewati KHUSUS
  utk karyawan itu. 3 call site diaudit: `SesiUjianHardController::index()`/`mulai()` (pakai
  `$request->user()->nik`), `JadwalUjianHardController::index()` (tetap global, admin
  bukan personal).
- [x] Controller baru `PermintaanWaktuHardController` (sisi karyawan: `ajukan`, `punyaKu`)
  dan `Admin\PermintaanWaktuHardAdminController` (sisi admin: `index`, `data`, `approve`,
  `reject` — approve/reject cuma bisa 1x, 422 kalau sudah diproses; reject wajib catatan,
  approve opsional, pola sama `KpiApprovalController::reject()`).
- [x] View: form pengajuan + daftar status pengajuan sendiri ditambahkan ke `hard-comp/
  kerjakan/index.blade.php` (modal + list, `$terbuka` sekarang PER-USER bukan global lagi);
  halaman admin baru `hard-comp/permintaan-waktu/index.blade.php` (tabel `pakTabel()` +
  tombol Setujui/Tolak, modal catatan wajib saat tolak).
- [x] Badge dashboard admin: `TugasPendingCalculator::menungguApprovalPermintaanWaktuHard()`
  (guard `hasRole('admin')`) masuk ke `totalPending()` — card ringkasan baru di dashboard +
  otomatis ikut badge lonceng notifikasi global (`layouts/app.blade.php`), pola sama
  "Menunggu Approval KPI".
- [x] Verifikasi: test end-to-end (`RefreshDatabase`, `Carbon::setTestNow()`) — ajukan+approve
  lalu terbuka KHUSUS nik itu (karyawan lain tidak ikut), di luar jendela jam yang disetujui
  otomatis kembali tertutup, ajukan 2x tanggal sama ditolak (422), approve/reject 2x ditolak
  (422), reject tanpa catatan ditolak (422), durasi diubah tidak mempengaruhi sesi lama tapi
  berlaku sesi baru — 3/3 skenario lolos (26 assertions). **Verifikasi visual** via Playwright
  browser nyata (2 browser context terpisah utk karyawan & admin): form pengajuan terisi &
  terkirim, daftar "punya saya" langsung tampil status Menunggu, dashboard admin & badge
  lonceng menghitung 1, halaman approval tampil lengkap dgn tombol Setujui/Tolak, approve
  mengubah status jadi Disetujui, reject dgn catatan mengubah status jadi Ditolak + catatan
  tampil. Data hasil verifikasi dibersihkan lagi setelahnya. `php artisan test`: 35 passed,
  3 failed pre-existing tidak terkait — tidak ada regresi.

### Tutup Celah IDOR Riwayat KPI (selesai + teruji) — Irisan J

Ditemukan lewat audit sistem menyeluruh (rating 1-10 tiap modul, lihat artifact laporan
"Audit Sistem PAK"), prioritas #1 dari daftar temuan — celah paling gampang dieksploitasi.

- [x] **Temuan**: `KpiRiwayatController::targetKpi()`/`capaian()` menerima ID mentah dari URL
  (`{kpiIndividuId}`/`{kpiCapaianKuartalId}`) tanpa pengecekan kepemilikan sama sekali —
  atasan mana pun yang login (role `atasan`) bisa membaca riwayat approval karyawan di luar
  timnya sendiri cukup dengan menebak/mengganti angka ID di URL.
- [x] **Perbaikan**: tambah method `bolehLihat(Request $request, string $karyawanNik, int
  $periode): bool` — admin selalu boleh (bypass), atasan HANYA boleh kalau
  `AtasanKaryawan::where('atasan_nik', ...)->where('karyawan_nik', ...)->where('periode', ...)
  ->exists()` — pola sama persis `PenilaianCapaianController::bolehDiproses()`/`diAssignKe()`
  yang sudah ada, dicontek bukan didesain dari nol. Dipanggil dari kedua endpoint sebelum data
  riwayat dikembalikan; gagal guard → 404 (bukan 403, supaya tidak mengonfirmasi ID itu ada).
  `capaian()` mengambil `karyawan_id`/`periode` lewat relasi `kpiCapaianKuartal->kpiIndividu`
  krn `KpiCapaianKuartal` tidak punya kolom itu langsung.
- [x] Verifikasi: test end-to-end (`RefreshDatabase`) — atasan yang BUKAN timnya kena 404 di
  `target-kpi/{id}` maupun `capaian/{id}`; atasan yang di-assign lewat `AtasanKaryawan` dapat
  200 + data riwayat lengkap; admin selalu dapat 200 tanpa perlu assignment; ID yang tidak
  ada sama sekali tetap 404 (bukan 500) — 2/2 skenario lolos. `php artisan test` (full suite):
  37 passed, 3 failed pre-existing tidak terkait (`KpiIndividuValidasiTest`, field `frekuensi`)
  — tidak ada regresi baru dari fix ini.

### Populasi Atasan Karyawan Sesuai Struktur Organisasi (selesai + teruji) — Irisan K

Sebelumnya cuma 6/235 karyawan yang punya baris `atasan_karyawan` (5 di antaranya krn
orphan NIK lama, sudah diperbaiki jauh sebelumnya) — item ini sempat ditunda ("skip dulu
deh yang atasan") krn belum ada sumber kebenaran soal siapa atasan siapa. User kirim foto SK
Struktur Organisasi PT Petrosida Gresik dan mengonfirmasi aturan berjenjang persis dari bagan
itu (bukan tebakan otomatis dari urutan jabatan semata seperti disangka sebelumnya).

- [x] **Aturan yang dikonfirmasi user** (BOD → Direktur → SVP → VP → Staf, per bagan SK):
  - urutan 1 (Direktur Utama/Direktur) → tidak punya atasan (puncak).
  - urutan 2 (SVP) → atasan = Direktur di direktorat yang sama (Direktorat Utama → langsung
    Direktur Utama, krn tidak ada Direktur khusus di situ).
  - urutan 3 (VP/AVP) → atasan = SVP di departemen yang sama.
  - urutan 4 (Staf Utama Direktorat, per-direktorat bukan per-departemen) → atasan = Direktur
    di direktorat yang sama.
  - urutan 5-9 (Staf Madya/Muda/Pemula, Pelaksana) → atasan = SVP di departemen yang sama —
    **bukan** dicocokkan ke VP per-seksi (dikonfirmasi user: terlalu rawan salah krn nama
    jabatan tidak selalu cocok persis nama seksi VP, simpel & konsisten lebih diutamakan).
  - Departemen tanpa SVP sama sekali (mis. "SPM Penagihan Piutang Macet", "Diperbantukan PT
    Yasida Makmur Abadi") → atasan1 langsung lompat ke Direktur/Direktur Utama direktoratnya,
    sesuai instruksi eksplisit "kalau gaada atasan 1, langsung ke atasan atasnya gpp".
  - "Atasan 2" (istilah proses approval) BUKAN kolom terpisah — tabel `atasan_karyawan` tetap
    flat 1 atasan langsung per baris; rantai 2-tingkat (Atasan 1 → Atasan 2) terbentuk krn
    atasan dari atasan juga punya barisnya sendiri (mis. VP → atasan1=SVP, dan SVP sendiri
    punya baris terpisah → atasan1=Direktur) — dibaca berjenjang oleh proses approval, bukan
    2 kolom di 1 baris.
- [x] Command baru `atasan:generate-struktur` (`--dry-run` utk pratinjau tanpa simpan) —
  kelompokkan karyawan per departemen/direktorat, terapkan aturan di atas, skip NIK yang
  sudah punya assignment periode aktif (tidak menimpa data manual yang sudah ada).
- [x] Verifikasi sample persis skenario yang dicontohkan user sebelum dijalankan sungguhan:
  SVP Administrasi Keuangan → Direktur Keuangan ✓, VP Evaluasi Strategik & Big Data → SVP
  Administrasi Keuangan ✓, SPM Penagihan Piutang Macet (tanpa SVP) → langsung Direktur Operasi
  ✓, Staf Utama DPB PT Yasida Makmur Abadi → Direktur Utama ✓.
- [x] Dijalankan: 226 baris baru tersimpan (periode 2026). Cakupan naik dari 6/235 → 232/235
  karyawan punya atasan tercatat — sisa 3 (Direktur Utama + 2 Direktur) memang wajar tidak
  punya atasan krn itu puncak organisasi.
- [x] `php artisan test` (full suite): 41 passed, 3 failed pre-existing tidak terkait — tidak
  ada regresi dari populasi data ini.
- [x] Dampak langsung: mengecilkan skala temuan audit Prioritas Tinggi #2 ("Fallback KPI
  tanpa atasan ke antrian admin") dari 229/235 karyawan berisiko macet jadi cuma 3/235 — item
  itu masih tercatat sbg pengaman jangka panjang tapi urgensinya jauh berkurang.

---

## Audit Sistem Menyeluruh (24 Agustus 2026) — Rating & Prioritas Perbaikan

Hasil audit lintas modul (KPI Individu, Soft Comp, Hard Comp) fokus keamanan/otorisasi,
integritas data, dan konsistensi logika bisnis. Rating keseluruhan **7.6/10** — fondasi
arsitektur konsisten, guard kepemilikan mayoritas benar, tapi ada beberapa temuan yang perlu
ditutup.

**Sub-skor**: Keamanan & Otorisasi 7/10 · Integritas Data 8/10 · Konsistensi Antar Modul 7/10 ·
Performa Query 8/10.

### Prioritas Tinggi

1. [x] **Tutup celah IDOR riwayat KPI** — `KpiRiwayatController.php` — **SELESAI, lihat Irisan J
   di atas**. Atasan mana pun bisa membaca riwayat approval karyawan di luar timnya lewat ID
   mentah di URL. Kenapa duluan: bisa dieksploitasi langsung oleh siapa pun beraskes atasan.
   Estimasi: kecil (1 method dicontek dari controller lain).
2. [ ] **Fallback KPI tanpa atasan ke antrian admin** — `KpiIndividuController.php:190` +
   `Admin/KpiApprovalController` — KPI karyawan yang submit otomatis berstatus
   `menunggu_atasan`, tanpa mengecek apakah karyawan itu punya baris `atasan_karyawan` aktif
   untuk periode itu. **Update**: root cause (229/235 karyawan tanpa atasan tercatat) sudah
   ditutup lewat command `atasan:generate-struktur` (lihat Irisan K) — sekarang cuma 3/235
   yang memang tidak punya atasan (Direktur Utama + 2 Direktur, puncak organisasi, wajar tidak
   punya atasan). Item ini masih relevan sbg pengaman jangka panjang (karyawan baru yang belum
   sempat di-assign, atau baris `atasan_karyawan` yang terhapus), tapi skala dampaknya sudah
   jauh lebih kecil drpd temuan awal. **Perbaikan**: tambahkan fallback di antrian admin — KPI
   berstatus `menunggu_atasan` yang karyawannya tidak punya baris `atasan_karyawan` aktif untuk
   periode itu, ikut ditampilkan ke admin sebagai "butuh assignment atasan dulu". Estimasi:
   sedang (1 query tambahan + 1 bagian UI admin).

### Prioritas Menengah

3. [x] **Samakan Hard Comp ke `periode_aktif`** — **SELESAI**. `SesiUjianHardController::
   dataTugas()`/`mulai()` (2 titik), `HasilHardCompController::index()`, dan
   `StatusUjianHardController::index()` sekarang baca `Setting::get('periode_aktif', (string)
   now()->year)` menggantikan `now()->year` langsung — pola sama persis `KpiIndividuController`.
   (Titik lain yang tadinya juga memakai `now()->year`, mis. `rekap()`/`ambilFilter()` di kedua
   controller Hard Comp, dibiarkan — itu default filter query param yang memang boleh
   di-override user, pola sama seperti hampir semua controller laporan lain, bukan bug.)
4. [x] **Bungkus transaksi di `PenilaianCapaianController`** — **SELESAI**. `nilai()` dan
   `kembalikan()` sekarang membungkus `update()`+`KpiRiwayatApproval::create()` dalam
   `DB::transaction()`, menyamakan dengan pola yang sudah dipakai `AtasanKpiController::approve()`/
   `reject()`.
5. [x] **Tambah validasi `exists:users,nik`** — **SELESAI**. Ditambahkan ke `atasan_nik`/
   `karyawan_nik` (`SimpanAtasanKaryawanRequest`), `nik_a`/`nik_b` (`SimpanKenalKaryawanRequest`),
   dan `nik`+`penilai_1..8` (`SimpanPenilaiSoftCompRequest`, tetap `nullable` utk slot kosong).

### Prioritas Rendah

6. [x] **Batch query di laporan KPI & tabel admin** — **SELESAI**. `KpiScoreCalculator::
   rekapSemuaKaryawan()`, `PenilaiSoftCompController::data()`,
   `Admin/AtasanKaryawanController::data()`, `Admin/KenalKaryawanController::data()` — semua
   diubah dari `User::firstWhere()`/`User::where()->first()` di dalam loop/`.map()` jadi 1x
   `User::whereIn('nik', $nikList)->get()->keyBy('nik')` sebelum loop, lookup di memori lewat
   `$pegawaiByNik->get($nik)`.
7. [x] **Departemen tanpa direktorat senyap dari eligibility lintas-direktorat** — **SELESAI**.
   `GenerateKenalSelevel::handle()` sekarang cek dulu departemen mana yang `direktorat_id`-nya
   null sebelum filter, lalu `$this->warn()` daftar nama departemen yang dilewati (kalau ada)
   sebelum lanjut proses seperti biasa.
8. [ ] **Jendela permintaan waktu ujian tidak bisa lewat tengah malam** —
   `PermintaanWaktuHardController.php:20` + `PermintaanWaktuHard.php:40-48` — validasi
   `jam_selesai after jam_mulai` membuat karyawan tidak bisa mengajukan jendela seperti
   23:00-01:00; kalau baris seperti itu pernah masuk lewat cara lain, `approvedUntukSekarang()`
   juga tidak akan pernah true untuk kombinasi itu (gagal senyap). **Perbaikan**: tidak perlu
   diperbaiki kecuali shift malam memang jadi kebutuhan nyata. Estimasi: n/a, ditunda sampai
   relevan.

### Sudah diverifikasi bersih (tidak perlu dicek ulang)

- Tidak ada sisa referensi aktif ke modul SKI yang sudah dihapus (sisa "Ski" cuma komentar
  dokumentasi historis).
- Tidak ada jalur di `GeneratePenilaiSoftComp` yang bisa membuat karyawan jadi penilai untuk
  dirinya sendiri.
- Semua route POST/PUT/DELETE ada di dalam grup middleware `auth`, dan `role:admin` vs
  `role:user,admin` konsisten dengan audiens masing-masing di semua modul.
- Tidak ada kredensial/secret ter-commit; `Hash::make()`/`password_migrated` dipakai konsisten.
- Semua key di `Setting` ditulis dan dibaca di suatu tempat — tidak ada konfigurasi mati/bentrok
  nama.

---

## Audit Ulang Menyeluruh (26 Agustus 2026) — Setelah Semua Perbaikan Sesi Sebelumnya

Audit ke-2 (functional + NFR paralel) setelah Irisan J/K + semua fix menengah/rendah selesai.
Rating keseluruhan **8.8/10** (naik dari 7.6/10 di audit pertama).

**Sub-skor**: Keamanan & Otorisasi 9/10 · Integritas Data 9/10 · Konsistensi Antar Modul 8/10 ·
Performa Query 9/10 · Test Coverage 6/10.

### Temuan & Perbaikan (semua langsung dikerjakan sesi ini)

1. [x] **Cap 100% bobot KPI bocor total di jalur admin** — **SELESAI, paling kritis**.
   `SimpanKpiIndividuRequest::withValidator()` menghitung total bobot existing pakai
   `$this->user()->nik` (NIK yang login) — benar untuk endpoint karyawan (`KpiIndividuController`),
   tapi SALAH untuk `Admin\KpiIndividuAdminController::store()` yang menerima NIK TARGET lewat
   route param `{nik}`, bukan NIK admin. Akibat: cap dihitung dari bobot KPI milik akun admin
   sendiri (biasanya 0), sehingga admin bisa menambah KPI karyawan manapun dengan total bobot
   jauh melebihi 100% tanpa error — validasi bisnis inti bocor total lewat jalur resmi.
   **Perbaikan**: `$karyawanNik = $this->route('nik') ?? $this->user()->nik` — pakai route
   param kalau ada (endpoint admin), fallback ke user login (endpoint karyawan).
2. [x] **`KpiIndividuController::destroy()` tanpa guard status** — **SELESAI**. Karyawan bisa
   hapus KPI miliknya sendiri kapan pun, termasuk yang sudah `aktif` (lolos approval 3 tingkat)
   atau sedang diproses atasan/admin — tanpa jejak (bukan soft-delete, tidak ada entry
   `KpiRiwayatApproval` utk aksi hapus). Risiko: karyawan menghindari evaluasi kinerja yang
   sudah berjalan dengan menghapus KPI-nya. **Perbaikan**: karyawan (bukan admin) hanya boleh
   hapus KPI berstatus `menunggu_atasan` atau `ditolak` — begitu ada keputusan atasan/admin
   tercatat, tidak bisa dihapus sendiri lagi. Admin tetap bebas hapus kapan saja.
3. [x] **N+1 residual di 5 controller yang belum tersentuh helper `PegawaiLookup`** —
   **SELESAI**. `Admin/KpiApprovalController::dataPending()`, `AtasanKpiApprovalController::
   dataPendingAtasan2()`, `AtasanKpiController::formatKpi()` (dipanggil per-KPI di
   `dataPending`/`dataRiwayat`), `Admin/PenilaianCapaianApprovalController::formatList()`, dan
   `Admin/PermintaanWaktuHardAdminController::data()` (2 lookup per baris: `nik` +
   `diproses_oleh`) — semua diubah ke batch `PegawaiLookup::byNik()` sebelum loop/`.map()`,
   pola sama seperti fix N+1 audit pertama.
4. [x] **N+1 tersembunyi di `SoftKkjScoreCalculator::nilaiAkhir()`** — **SELESAI**. Dipanggil
   per-NIK di `HasilPenilaianSoftCompController::rows()` (dipakai rekap, PDF, Excel export),
   tiap panggilan query `HasilPenilaianSoftComp` sendiri. Ditambahkan method baru
   `nilaiAkhirBatch(iterable $nikList, int $periode)` — 1 query `whereIn`+`groupBy('nik')`,
   method lama `nilaiAkhir()` tetap ada (dipakai lewat `hitungDariRows()` private yang dipakai
   bersama, tidak ada duplikasi logic).
5. [x] **Race condition check-then-act tanpa lock di gate approval per-NIK** — **SELESAI**.
   `Admin/KpiApprovalController::approve/reject`, `AtasanKpiApprovalController::
   approveAtasan2/rejectAtasan2`, `Admin/PermintaanWaktuHardAdminController::approve/reject`
   — query cek status + `lockForUpdate()` sekarang di DALAM `DB::transaction()` (sebelumnya
   cek status di luar transaksi, baru transaksi terpisah utk update). 2 admin approve+reject
   NIK/pengajuan yang sama nyaris bersamaan sekarang: yang kedua menunggu lock lepas, baca
   ulang status di dalam transaksi (sudah berubah), dan otomatis dapat "tidak ada yang
   menunggu approval" alih-alih ikut memproses baris yang sama 2x.
6. [x] **Reset status approval saat resubmit KPI tidak membersihkan jejak Atasan-2** —
   **SELESAI**. `KpiIndividuController::store()` (edit oleh karyawan) sekarang ikut reset
   `skor_atasan_2`/`catatan_atasan_2`/`disetujui_atasan_2_oleh` ke null saat resubmit, sejajar
   dengan reset `skor_atasan`/`catatan_penolakan`/`ditolak_oleh` yang sudah ada — versi baru
   KPI tidak lagi bisa menampilkan catatan approval Atasan-2 dari versi lama yang sudah tidak
   relevan.
7. [x] **`KpiIndividuController::uploadCapaian()` tanpa test** — **SELESAI**. Test baru
   `KpiUploadCapaianTest.php` (3 skenario, permanen bukan smoke sekali-pakai): upload baru
   tersimpan dgn dokumen (pakai PDF signature asli via helper `pdfPalsu()`, bukan
   `UploadedFile::fake()` yg gagal cek `finfo`); upload ulang mengganti row dokumen lama
   (bukan menumpuk — diverifikasi row id dokumen berubah, bukan cuma nama file, krn naming
   deterministik bisa menghasilkan nama sama); guard kepemilikan (nik lain ditolak 404).
8. [x] **Rasio test vs controller ~12%** — **SEBAGIAN SELESAI**. Ditambahkan test permanen
   utk 2 controller besar yang sebelumnya nol test: `StandarSoftCompTest.php` (4 skenario:
   bulk-insert dedupe guard yg pernah timeout di masa lalu, update, destroy, guard non-admin)
   dan `SoalHardCompTest.php` (5 skenario: simpan soal+jawaban gabungan, edit tidak
   menggandakan jawaban, guard hapus soal/tipe yg sudah dipakai sesi ujian, guard non-admin).
   Controller lain yang masih nol test dibiarkan — sudah wajar utk tool internal 235 user,
   endpoint paling kritis (approval KPI + 2 controller besar ini) sudah tercover.

### Verifikasi

- Test baru (`_SmokeKpiAdminGuardTest`, dihapus setelah lolos): admin coba tambah KPI karyawan
  lain melebihi 100% bobot → 422 (sebelumnya lolos, ini bug-nya); tambah pas 100% → 200 (masih
  boleh, guard tidak overzealous). Karyawan hapus KPI `aktif` → 422 (tidak terhapus); hapus KPI
  `menunggu_atasan` → 200 (terhapus). Kedua skenario lolos.
- Test baru permanen (tetap ada di `tests/Feature/`): `KpiUploadCapaianTest` (3 skenario),
  `StandarSoftCompTest` (4 skenario), `SoalHardCompTest` (5 skenario) — total 12 test baru,
  semua lolos.
- `php artisan test` (full suite): 53 passed, 3 failed pre-existing tidak terkait
  (`KpiIndividuValidasiTest`, field `frekuensi`) — tidak ada regresi baru dari semua fix ini.

### Status akhir

Semua 8 item dari audit ulang ini sudah dikerjakan (5 fix kode + penambahan test). Rating
audit ulang sebelumnya 8.8/10 — dengan race condition, reset audit-trail, dan test coverage
2 controller besar ini selesai, celah yang tersisa tinggal controller kecil lain yang belum
tersentuh test (wajar utk tool internal, tidak darurat).

---

## Audit Ulang Keempat (26 Agustus 2026) — Setelah Rangkaian Perbaikan Sebelumnya

Audit ke-4 (functional + NFR paralel), fokus mencari temuan baru yang belum tersentuh
audit-audit sebelumnya.

### Ditemukan & langsung diperbaiki

1. [x] **`Admin/PenilaianCapaianApprovalController` — 4 method tanpa transaksi/lock sama
   sekali** — SELESAI. `approveAtasan2`, `kembalikanAtasan2`, `approveAdmin`,
   `kembalikanAdmin` tidak punya `DB::transaction()`/`lockForUpdate()` sama sekali,
   beda dari sibling `KpiApprovalController`/`AtasanKpiApprovalController` yang sudah
   diperbaiki di audit sebelumnya. 2 admin/atasan-2 approve+kembalikan baris capaian yang
   sama nyaris bersamaan bisa saling menimpa. Diperbaiki dengan pola sama:
   `lockForUpdate()` + re-check status di dalam `DB::transaction()`.
2. [x] **`Admin/KpiIndividuAdminController::store()` tidak reset jejak approval saat admin
   edit KPI existing** — SELESAI. Admin mengedit bobot/target KPI yang statusnya `ditolak`
   atau `menunggu_atasan_2` tidak mereset status/skor lama — versi baru KPI bisa membawa
   catatan approval dari definisi lama yang sudah berubah. Diperbaiki: admin edit KPI
   existing sekarang langsung set `status_approval = 'aktif'` + reset semua jejak approval
   (atasan 1 & 2), konsisten dengan `KpiIndividuController::store()` versi karyawan.
3. [x] **`LaporanKpiIndividuController::index()` tidak pakai `Setting::get('periode_aktif')`**
   — SELESAI. Satu-satunya controller laporan yang masih pakai `now()->year` langsung,
   sekarang disamakan dengan pola controller lain.
4. [x] **N+1 di `HasilHardCompQuery::rekapPerPegawai()`** — SELESAI. `User::firstWhere()`
   per-NIK di dalam `.map()`, dipakai laporan/export Hard Comp. Dibatch dengan
   `PegawaiLookup::byNik()`.
5. [x] **`ResetPenilaianController::reset()` (bulk-delete permanen) tanpa log** — SELESAI.
   Ditambahkan `Log::warning()` sebelum response, mencatat siapa, periode, filter
   departemen/nik, dan jumlah baris yang terhapus — konsisten dengan logging login/approval
   KPI yang sudah ada.

### Temuan yang ternyata SUDAH aman (false positive dari audit, diverifikasi manual)

- `PenilaianSoftCompController::simpanJawaban()` — audit menyangka tidak ada cross-check
  `jawaban_soft_comp_id` vs `soal_soft_comp_id`, tapi validasi itu sudah ada di
  `SimpanJawabanPenilaianSoftCompRequest::withValidator()` (dibuat & ditest sesi sebelumnya).
- `SoftKkjScoreCalculator::semuaPenilaiSudahSubmit()` pakai `first()` — audit khawatir soal
  duplikat baris `PenilaiSoftComp` per NIK+periode, tapi tabel itu sudah punya
  `unique(['nik', 'periode'])` di level migration, jadi duplikat tidak mungkin terjadi.

### Verifikasi

- Smoke test (`_SmokeCapaianAdminGuardTest`, dihapus setelah lolos): approve capaian 2x
  berturut-turut → yang kedua 404 (tidak diproses ulang); admin edit KPI existing yang
  tadinya `ditolak` dengan jejak Atasan-2 lengkap → status jadi `aktif`, semua jejak approval
  (termasuk Atasan-2) null. Kedua skenario lolos.
- `php artisan test` (full suite): 55 passed (naik dari 53), 3 failed pre-existing tidak
  terkait (`KpiIndividuValidasiTest`, field `frekuensi`) — tidak ada regresi baru.

---

## Pensiunkan Akun Dummy `ATASAN2-SPI` (26 Agustus 2026)

User bertanya apakah akun dummy `ATASAN2-SPI` (dibuat sebelum struktur organisasi resmi
dipetakan, representasi sementara "Staf Utama Direktorat Utama" krn belum ada NIK real)
sudah bisa dihapus, karena atasan-2 sekarang sudah ter-plot dari data struktur organisasi
asli (`atasan:generate-struktur`, lihat Irisan K).

- [x] **Ditemukan user real dengan jabatan sama persis**: `TP07204` (Yayang Aritonang) —
  "Staf Utama Direktorat Utama", tapi belum jadi atasan siapa pun. `ATASAN2-SPI` masih
  dirujuk di 3 tempat saat dicek: 1 baris `atasan_karyawan` (atasan Erfan/`2115300`), 4 baris
  `PenilaiSoftComp` sbg penilai, 1 baris `PenilaiSoftComp` sbg yang dinilai.
- [x] **2 konflik ditemukan sebelum migrasi data** (dicek manual dulu, tidak main hapus):
  (a) 1 baris Soft Comp sudah punya `TP07204` DAN `ATASAN2-SPI` di slot berbeda (kalau
  digabung → org yang sama duplikat di 2 slot); (b) 1 baris lain `TP07204` sendiri yang
  dinilai, dgn `ATASAN2-SPI` sbg salah satu penilainya (kalau diganti `TP07204` → menilai
  diri sendiri, dilarang sistem). **Perbaikan**: slot itu dikosongkan (tanpa pengganti),
  bukan dipaksa diisi.
- [x] **Migrasi data** (dalam 1 `DB::transaction()`): `atasan_karyawan.atasan_nik`
  `ATASAN2-SPI` → `TP07204`; 2 baris `PenilaiSoftComp` yang tidak konflik diganti ke
  `TP07204`; 2 baris konflik dikosongkan slotnya saja; akun `ATASAN2-SPI` di-set
  `aktif = false` (bukan dihapus permanen, jaga histori).
- [x] **1 baris sisa ditemukan saat verifikasi**: `PenilaiSoftComp` dimana `ATASAN2-SPI`
  sendiri yang dinilai (bukan sbg penilai) — tidak bisa dipindah ke `TP07204` (bentrok
  `unique(['nik','periode'])` krn `TP07204` sudah py baris sendiri sbg yang dinilai +
  akan jadi menilai-diri-sendiri). Dicek dulu: 0 sesi `PenilaianSoftComp` yang sudah
  berjalan utk baris ini (aman) → baris dihapus total, bukan diedit.
- [x] Verifikasi akhir: 0 rujukan aktif ke `ATASAN2-SPI` di `atasan_karyawan`,
  `PenilaiSoftComp` (semua kolom), maupun `KpiIndividu`. `php artisan test`: 56 passed,
  3 failed pre-existing tidak terkait — tidak ada regresi dari migrasi data ini.

---

### Sisa Fase 3 (BELUM)

- [ ] Dokumentasikan keputusan dead table subsistem B (tabel mana yang di-drop) dengan bukti verifikasi produksi
- [ ] Deploy staging, uji 1 siklus penuh
- [ ] Rollout, **nonaktifkan versi PHP lama modul Hard**
- [ ] **Siapkan web server produksi (Nginx + PHP-FPM), bukan `php artisan serve`** — dibahas
  26 Agustus 2026 saat user tanya "gimana ngehandle kalo traffic naik". Kode aplikasi sendiri
  sudah siap untuk beban 235 karyawan akses bersamaan (index DB rajin di kolom hot-path, N+1
  sudah dibersihkan lewat `PegawaiLookup::byNik()` di semua controller approval) — yang belum
  siap adalah CARA MENJALANKANNYA: `php artisan serve` itu single-threaded, cuma cocok utk
  dev/demo lewat tunnel, bukan produksi. Sebelum go-live: (a) Nginx + PHP-FPM (bisa proses
  banyak request paralel, beda dari `artisan serve`), (b) cek `max_connections` MySQL cukup
  (default 151, harusnya cukup utk 235 user krn tidak semua connect persis bersamaan), (c)
  opsional naikkan `SESSION_DRIVER` dari `cookie` ke `database` kalau perlu bisa invalidate
  sesi tertentu dari sisi admin. Tidak darurat sekarang (dev/tunnel saat ini cukup utk testing
  internal), tapi wajib sebelum rollout produksi sungguhan.

**Kriteria selesai Fase 3**: sama seperti Fase 2 + dokumentasi keputusan dead table. **Progres saat ini**: seluruh sisi admin DAN layar pengerjaan ujian karyawan selesai & teruji end-to-end (termasuk verifikasi visual browser). Sisa: dokumentasi dead table subsistem B, deploy staging, disable PHP lama — semua butuh akses produksi/staging yang belum tersedia.

---

## Fase 4 — Soft Competency (KKJ) — Paling Kompleks

Referensi kode lama: `fungsiNilai.php`, `filterOutlier.php`, `master_soal.php`, `standard_kkj.php`, `penilaian_admin.php`, `prosesNilai1.php`, `hasilNilai.php`, `hasilNilaidownloadExport.php`, view `vw_hasilnilai`.

- [x] **BLOCKING (SELESAI)**: aturan fallback `±2` (saat IQR=0) di `filterOutlier.php` sudah diputuskan bersama pengguna. Angka 2 tidak pernah divalidasi dan pada skala 1-4 justru membuat aturan outlier tidak pernah aktif ([3,3,3,3,4] = 3.2, identik rata-rata biasa). **Keputusan: ganti fallback jadi ±0.5**, sehingga saat penilai bulat sepakat, nilai yang menyimpang dibuang ([3,3,3,3,4] = 3.0). Pengali 1.5*IQR untuk kasus tidak sepakat tetap. Aturan n<4 "jangan buang apa-apa" tetap. Terdokumentasi di const `OutlierCalculator::TOLERANSI_SAAT_SERAGAM`.
- [x] **Irisan A (selesai + teruji) — Tahap penyiapan data, sengaja MENGHINDARI item blocking di atas.** Yang dibangun hanya bagian yang tidak menyentuh kalkulasi nilai sama sekali: Manage Soal & Jawaban (termasuk kategori kompetensi), Standar KKJ, dan monitor Status Penilaian. **Hasil Penilaian + Proses Penilaian (agregasi) TIDAK dibangun** — keduanya bergantung pada `hitungSoftKKJ`/`hitungRataTanpaOutlier` yang masih menunggu review. Di UI, Hasil Penilaian tampil sebagai kartu "Segera Hadir" supaya jelas belum ada, bukan terlewat.
- [x] Migration skema Soft/KKJ konsolidasi: `tipe_soft_comp`, `soal_soft_comp`, `jawaban_soft_comp`, `standar_soft_comp` (penamaan bersih tanpa suffix `2`, FK antar tabel, `cascadeOnDelete` dari soal ke jawaban+standar)
- [x] **Penyederhanaan disengaja vs `standarpeg2` lama**: sistem lama menyimpan `idjabatan` + `iddep` + SALINAN TEKS nama jabatan (denormalisasi). Di Laravel cukup `jabatan_id` — departemen dibaca lewat relasi `Jabatan->departemen`. Konsisten dgn modul Data Pegawai & Jabatan.
- [x] **Perubahan aturan disengaja — pengisian otomatis nilai Std**: sistem lama menebak std dari TEKS nama jabatan (`stripos` "Manager"/"Kabag"/"Kasi"/dst di `standard_kkj_add.php:2-21`); jabatan yang namanya tidak persis cocok diam-diam dapat `std=0` alias tidak ikut dinilai sama sekali. Diganti memakai kolom `jabatan.urutan` yang memang sudah jadi penanda jenjang resmi. **Perhatikan kedua skala berlawanan arah** (`urutan` 1 = paling senior, `std` 5 = paling senior) sehingga nilainya dibalik: `StandarSoftComp::usulanStd()`. Hasilnya cuma usulan awal — SDM tetap bisa mengubah std per baris.
- [x] Model `TipeSoftComp`, `SoalSoftComp`, `JawabanSoftComp`, `StandarSoftComp` + scope `berlaku()` (menggantikan literal `std != 0` yang tersebar di banyak query sistem lama) + `SoftCompMasterSeeder`
- [x] `SoalSoftCompController` (CRUD kategori + CRUD soal + generate/replace 4 opsi skala sekaligus, pola sama dgn `MasterSoalSkiController::simpanJawabanSkala`), `StandarSoftCompController` (tambah massal matriks jabatan × soal dgn dedupe, ubah std, hapus), `StatusPenilaianSoftCompController` (monitor read-only)
- [x] View: `soft-comp/index` (kartu sub-menu), `soft-comp/master-soal/index` (2 tab Soal + Kategori dalam 1 halaman, pola `$store` Alpine yg sama dgn Data Pegawai & Jabatan), `soft-comp/standar/index`, `soft-comp/status/index` — semuanya memakai komponen yang sudah ada (`pakTabel`, `pakTombolIkon`, `pakKonfirmasi`, `pakDropdown`), tanpa CSS/helper JS baru
- [x] **Catatan jujur di UI**: kolom "Sudah Menilai" di halaman Status Penilaian selalu 0 dan diberi keterangan eksplisit, karena tabel penilaiannya memang belum ada — angkanya sengaja tidak dikarang supaya tidak terlihat seolah sudah ada penilaian masuk
- [x] **Irisan B (selesai + teruji)**: `SoftKkjScoreCalculator` + unit test, tabel `penilaian_soft_comp`/`penilaian_detail_soft_comp` (ternormalisasi, bukan kolom wide), form pengisian nilai oleh penilai, agregasi otomatis (port `prosesNilai.php`), dan Hasil Penilaian + export. `OutlierCalculator` dipakai langsung, tidak diubah.
- [x] **Keputusan desain dikonfirmasi user sebelum coding**: (a) tetap 8 slot penilai (`penilai_soft_comp` sudah begitu sejak Irisan A, tidak diperluas ke 10 seperti kapasitas `menilai2` legacy — bug cap-di-8 legacy jadi tidak relevan karena assignment sendiri sudah dibatasi 8); (b) **TIDAK ada tahap approval/verifikasi** seperti SKI — begitu semua penilai yang ditugaskan submit final (`tersimpan='y'`), sistem langsung agregasi ke hasil, port persis `prosesNilai.php` legacy (tidak menambah proses verifikasi baru yang tidak ada di sistem lama maupun diminta).
- [x] Migration `penilaian_soft_comp` (PK `idpenilaian`, 1 sesi = 1 penilai→1 pegawai per periode, TANPA kolom quarter — KKJ legacy hanya berperiode tahun) dan `penilaian_detail_soft_comp` (upsert per soal via UNIQUE `penilaian_soft_comp_id+soal_soft_comp_id`, pola sama `penilaian_detail_ski`)
- [x] Migration `hasil_penilaian_soft_comp` — beda dari `hasil_penilaian_ski`: menyimpan hasil AGREGAT per soal langsung (`rerata_soal`, `kkj_soal`, `std`) bukan baris mentah per penilai, karena Soft Comp memang dinilai banyak penilai per soal by design (tidak ada "1 penilai final" seperti SKI)
- [x] Model `PenilaianSoftComp` (`isTersimpan()`), `PenilaianDetailSoftComp`, `HasilPenilaianSoftComp`
- [x] Buat `Services/OutlierCalculator.php` — port `hitungRataTanpaOutlier()` **dengan unit test** (`tests/Unit/OutlierCalculatorTest.php`, 17 kasus: n<4, n>=4, IQR=0 fallback ±0.5, nilai null/kosong/0 di-skip, plus kasus pembeda vs sistem lama)
- [x] Buat `Services/SoftKkjScoreCalculator.php` — port `hitungSoftKKJ()`+`prosesNilai.php`, baca dari `penilaian_detail_soft_comp` ternormalisasi (bukan trik pivot posisional `GROUP_CONCAT` legacy yang rapuh), **dengan unit test** (`tests/Feature/SoftKkjScoreCalculatorTest.php`, 4 skenario: agregasi tertahan sampai semua penilai submit, `kkjSoal` dibatasi maks 4, nilai akhir = rata-rata simpel `kkjSoal` lintas soal + grade band, `nilaiAkhir()` null kalau belum ada hasil)
- [x] `PenilaianSoftCompController` (dataTugas via slot `penilai_1..8`, mulai, show, dataSoal, simpanJawaban, submitFinal — submitFinal memicu `SoftKkjScoreCalculator::agregasi()` otomatis, menggantikan tombol admin manual di legacy) — route `role:user,admin`, guard kepemilikan eksplisit `nikpenilai=auth()->nik` di semua endpoint sama seperti `PenilaianSkiController`
- [x] `HasilPenilaianSoftCompController` (rekap, detailSoal, export PDF/Excel asli) — route `role:admin`, hanya menampilkan pegawai yang sudah punya hasil (bukan tampil dgn nilai 0)
- [x] Regression test: belum ada data historis produksi untuk dibandingkan (lihat catatan `vw_hasilnilai` di bawah — definisinya tidak ditemukan di repo). Formula diverifikasi lewat unit test terhadap turunan manual dari `fungsiNilai.php`, bukan dibandingkan ke data produksi riil.
- [x] Migration skema Soft/KKJ konsolidasi lainnya (`soal`, `jawaban`, `tipe`, `standarpeg2`) — selesai di Irisan A
- [x] Model + Controller + view: Master Soal & Jawaban KKJ — selesai di Irisan A
- [x] Model + Controller + view: Standar KKJ — selesai di Irisan A
- [x] Assignment penilai Soft Competency — sudah ada sebelumnya (`penilai_soft_comp`, s.d. 8 penilai/pegawai/periode) di menu Master Data
- [x] Kolom "Sudah Menilai" di Status Penilaian (sebelumnya hardcode 0) sekarang dihitung sungguhan dari `penilaian_soft_comp` yang `tersimpan='y'`
- [x] Export PDF/Excel untuk data yang **tidak butuh rumus outlier**: Standar KKJ & Status Penilaian (`StandarSoftCompExport`, `StatusPenilaianSoftCompExport` + view PDF). Export nilai akhir (`HasilPenilaianSoftCompExport` + `soft-comp/hasil/pdf.blade.php`) selesai di Irisan B.
- [x] Model + Controller + view: Proses Penilaian (form pengisian nilai oleh penilai + agregasi) — selesai Irisan B
- [x] Model + Controller + view: Hasil Penilaian + export asli — selesai Irisan B
- [x] Tes end-to-end via curl, seluruh skenario lolos: dataTugas tampil (assignment lama+baru), guard self-assessment ditolak (422), mulai sesi berhasil, dataSoal grouped by tipe, isi 4/5 jawaban lalu submit ditolak (422, pesan jumlah soal jelas), isi soal terakhir lalu submit berhasil (200) dan agregasi otomatis terpicu langsung (`hasil_penilaian_soft_comp` terisi benar), edit jawaban setelah final ditolak (422), user lain akses sesi bukan miliknya ditolak (403), non-admin akses `soft-comp/hasil` ditolak (403), rekap+detail-soal+export PDF (`%PDF` asli)+export Excel (ZIP asli) semua benar dengan grade A-D sesuai band
- [ ] Deploy staging, uji 1 siklus penuh, bandingkan hasil dengan periode sebelumnya di sistem lama — **ditunda, butuh akses staging/data historis produksi**
- [ ] Rollout, **nonaktifkan versi PHP lama modul Soft/KKJ**

**Kriteria selesai Fase 4**: aturan outlier sudah direview & terdokumentasi tertulis dari stakeholder ✅, hasil kalkulasi Laravel vs PHP lama cocok pada data historis riil (atau selisih terjelaskan) — **belum bisa diverifikasi, butuh data historis produksi**. **Progres saat ini**: Irisan A (penyiapan data) dan Irisan B (Proses Penilaian + agregasi otomatis + Hasil Penilaian + export) selesai & teruji end-to-end — seluruh alur inti Soft Comp dari input sampai laporan+export sudah bisa dipakai. Sisa: regression check angka vs data historis produksi, deploy staging, dan disable PHP lama — ditunda sampai ada akses lingkungan staging/produksi.

### Irisan C (selesai + teruji) — Perbaikan kualitas & polish pasca Irisan B

Ditemukan lewat audit menyeluruh setelah Irisan B selesai, membandingkan modul Soft Comp dengan modul SKI yang jadi blueprint-nya.

- [x] **Bug ditemukan**: dashboard punya seksi berlabel "SoftComp" yang SEMUA link-nya mengarah ke modul SKI (`/ski/*`), bukan ke modul Soft Comp/KKJ yang sebenarnya (`/soft-comp/*`) — akibat penamaan lama di codebase yang menyebut SKI sebagai "SoftComp" di UI. Diperbaiki: `resources/views/dashboard.blade.php` di-split jadi 2 seksi terpisah yang benar ("SKI" dan "Soft Competency (KKJ)"), masing-masing dengan kartu tugas sendiri.
- [x] **Bug ditemukan**: badge notifikasi tugas pending (bell icon, dipakai di semua halaman via `AppServiceProvider` view composer) hanya menghitung tugas SKI (`TugasPendingCalculator`), buta total terhadap tugas Soft Comp. Diperbaiki: tambah `TugasPendingCalculator::tugasPenilaianSoftCompBelumSelesai()`, diikutkan ke `totalPending()`.
- [x] **Bug ditemukan**: `SoalSoftCompController::destroy` (dan pola sama di `MasterSoalSkiController::destroy`) langsung `$soal->delete()` tanpa cek FK — soal yang sudah dipakai di `penilaian_detail_soft_comp`/`penilaian_detail_ski` (FK tanpa `cascadeOnDelete()`) akan melempar `QueryException` mentah (500) alih-alih pesan jelas. Diperbaiki: guard `exists()` sebelum delete di kedua controller, balikin 422 "Soal ini sudah dipakai dalam penilaian, tidak dapat dihapus." — pola sama dgn guard `destroyTipe()` yang sudah ada.
- [x] **Rapikan penamaan route**: `penilaian-soft-comp.*` di-rename jadi `soft-comp.penilaian.*` supaya konsisten dgn pola `soft-comp.hasil.*`/`soft-comp.master-soal.*`. URL path TETAP `/penilaian-soft-comp` (sengaja tidak dipindah ke bawah prefix `/soft-comp/*` karena middleware beda — grup ini `role:user,admin`, prefix `soft-comp` lain admin-only).
- [x] Tambah 2 unit test ke `SoftKkjScoreCalculatorTest.php`: (a) titik batas `OutlierCalculator::MIN_PENILAI_UNTUK_TRIM=4` diverifikasi lewat jalur agregasi Soft Comp sesungguhnya (4 sesi penilai nyata, bukan array literal) — kasus `[3,3,3,4]` outlier terbuang jadi rerata 3.0; (b) soal dengan `std=0` diverifikasi benar-benar DIKECUALIKAN TOTAL dari `hasil_penilaian_soft_comp` (bukan cuma `kkj_soal=0`) karena scope `StandarSoftComp::berlaku()` — regresi test kalau scope ini kelak lepas dari `agregasi()`.
- [x] Audit perbandingan route surface SKI (45 route) vs Soft Comp (41 route) — dikonfirmasi paritas aksi-per-aksi 1:1 utk semua flow yang memang ada di Soft Comp (master-soal, standar, status, penilaian, hasil).

### Sisa temuan Irisan C — BELUM dikerjakan

- [x] ~~Label "SoftComp" di seluruh `resources/views/ski/*`~~ — **jadi tidak relevan**: dikonfirmasi user modul SKI sudah digantikan sepenuhnya oleh KPI Individu yang sekarang. Modul SKI **dihapus total** (lihat Irisan F), bukan direname.
- [x] **[DIKONFIRMASI BISNIS]** `StandarSoftComp` TIDAK punya approve/unapprove per pegawai (beda dari `StandarPegSki.app` di SKI) — dikonfirmasi user ke SDM/atasan: **memang sengaja begitu, bukan kekurangan**. Tidak perlu ditambah. Catatan jadi tidak relevan lagi karena modul SKI sendiri sedang dihapus (lihat Irisan F).
- [x] ~~Endpoint `show` polos untuk 1 soal di Soft Comp~~ — **dicek, bukan gap**: grep seluruh
  codebase (routes, views, JS) tidak menemukan satu pun pemanggil `master-soal.show` untuk Soft
  Comp. `soft-comp.master-soal.jawaban.data` (soal+jawaban sekaligus) sudah mencukupi kebutuhan
  UI yang ada. Tidak perlu dibangun. (Referensi `ski.master-soal.show` di catatan lama sudah
  tidak relevan juga krn modul SKI dihapus, lihat Irisan F.)
- [x] ~~Fitur "Generate Penilai" otomatis (bulk-assign)~~ — **selesai, lihat Irisan E**: `softcomp:generate-penilai`. SKI (`generate_penilai_bulk.php` legacy) masih belum di-port, tetap dicatat sbg item terbuka terpisah kalau dibutuhkan nanti.

### Irisan D (selesai + teruji) — Data pegawai asli + Standar KKJ lengkap

- [x] **Import data pegawai asli**: 234 pegawai dari 12 unit kerja (Administrasi Keuangan,
  Komersial, Produksi, Rantai Pasok, Riset & Pengembangan, SPI, SDM & Tata Kelola, 3 Direktorat,
  SPM Penagihan Piutang, Diperbantukan PT Yasida) via command baru `import:pegawai` (`app/Console/
  Commands/ImportPegawai.php`), sumber `storage/app/pegawai-agustus-2026.csv`. Departemen 4→16,
  Jabatan 0→177 (dgn `urutan` 1-9 terpetakan otomatis dari 9 kata kunci jenjang jabatan —
  Direktur/SVP/VP-AVP/Staf Utama-SPM/Staf Madya/Staf Muda/Staf Pemula/Pelaksana Satu/Pelaksana
  Muda), User 8→237. Idempotent (dites jalan 2x, angka identik), tidak ada regresi test.
- [x] **Generate Standar KKJ untuk seluruh 177 jabatan** (3.717 baris = 177×21 soal, sebelumnya
  cuma 8 jabatan dummy/168 baris) — dipicu via endpoint `soft-comp.standar.store` yang sudah ada,
  tapi request HTTP awal timeout (30 detik, 3.549 baris lewat loop `create()` satu-satu terlalu
  lambat) sehingga sisa 729 baris (34 jabatan) diselesaikan via bulk `insert()` chunked (500/batch)
  langsung di tinker, memakai logic dedupe+formula IDENTIK dgn controller (`usulanStd()` per
  jabatan, skip pasangan yang sudah ada). **Update (Irisan E)**: root cause timeout (`store()`
  loop `exists()`+`create()` per pasangan, N×M query) sudah diperbaiki — dedupe-check jadi 1
  query `whereIn`, insert jadi bulk `insert()` chunked 500/batch. Dites ulang skenario yg dulu
  timeout (169 jabatan x 21 soal = 3.549 pasangan): 0.41 detik (sebelumnya >30 detik timeout).
- [x] Diverifikasi: 0 jabatan tanpa standar, 0 jabatan dgn standar tidak lengkap (bukan 21 baris),
  0 pasangan (jabatan,soal) duplikat, nilai `std` konsisten formula `usulanStd()` di semua jenjang
  (Direktur urutan=1→std=5, SVP urutan=2→std=4, VP urutan=3→std=3, dst turun ke floor std=1 utk
  jabatan urutan≥5 sesuai `max(1, STD_MAKS+1-urutan)`).

### Irisan E (selesai + teruji) — "Siapa Menilai Siapa": Direktorat + Kenal + Auto-Generate Penilai

- [x] **Housekeeping data**: duplikat NIK Erfan (`T2115300` lama vs `2115300` hasil import PDF)
  dihapus beserta cascade (1 `PenilaiSoftComp`, 1 sesi `PenilaianSoftComp`+detail, 21
  `HasilPenilaianSoftComp`) — `2115300` jadi satu-satunya akun. Akun dev `ADMIN01`/`ATASAN2-SPI`
  dipindah dari departemen dummy ke departemen riil (SDM & Tata Kelola / SPI). 4 departemen dummy
  lama dihapus. `Departemen::count()` 16→12 bersih.
- [x] **Struktur `Direktorat`** (migrasi `create_direktorat_table` + `departemen.direktorat_id`,
  model `Direktorat`/`Departemen::direktorat()`) — mapping final 12 baris `departemen` ke 3
  Direktorat mengikuti **SK Struktur Organisasi PT Petrosida Gresik resmi** (difoto user,
  berlaku 26 Mei 2026), BUKAN tebakan nama: Direktorat Utama ← SPI + Diperbantukan PT Yasida
  Makmur Abadi (garis koordinasi langsung ke Dirut); Direktorat Keuangan ← Administrasi Keuangan,
  SDM & Tata Kelola, Rantai Pasok; Direktorat Operasi ← Komersial, Produksi, Riset &
  Pengembangan, SPM Penagihan Piutang Macet.
- [x] **Tabel `kenal_karyawan`** (pasangan NIK simetris, permanen/tidak per-periode) + model
  `KenalKaryawan::kenal($nikA, $nikB)`: sama departemen otomatis eligible (tanpa baris di
  tabel), beda departemen 1 direktorat wajib ada baris eksplisit, beda direktorat diblok default
  kecuali admin override manual. Admin CRUD di `/master-data/kenal-karyawan`
  (`Admin\KenalKaryawanController`, request `SimpanKenalKaryawanRequest`).
- [x] **Endpoint `GET /master-data/kenal-karyawan/eligible/{nik}`** — daftar kandidat penilai
  eligible utk 1 NIK, dipakai di 2 tempat: panel "Cek Siapa Bisa Menilai Siapa" (halaman Relasi
  Kenal Karyawan) dan dropdown penilai di form Assignment Penilai.
- [x] **Cap 10x jadi penilai/periode** di `SimpanPenilaiSoftCompRequest::MAX_JADI_PENILAI` — pola
  identik `MenilaiSki::MAX_RATE`, terpisah dari cap 8-slot-per-baris yang sudah ada.
- [x] **`php artisan softcomp:generate-penilai {periode} [--dry-run]`** — usulan draft assignment
  8 penilai/karyawan, prioritas atasan (`AtasanKaryawan`) + rekan 1 departemen dulu baru kenal
  lintas-departemen, filter kandidat yg sudah kena cap 10x. Hasil draft, admin tetap bisa edit
  manual. Dites di data 234 pegawai riil: 209/233 dapat 8 penilai penuh otomatis, 24 sisanya
  (mayoritas jabatan senior/tim kecil) dilaporkan sbg warning utk dilengkapi manual.
- [x] **Form Assignment Penilai** (`master-data/penilai-soft-comp.blade.php`) di-upgrade dari raw
  NIK text input ke dropdown pencarian: pilih pegawai yang dinilai → 8 slot penilai otomatis
  terisi hanya kandidat eligible. Mode edit tetap menampilkan penilai yang sudah ter-assign walau
  belum eligible (mis. relasi kenal ditambah belakangan), supaya admin bisa ganti 1 slot tanpa
  kehilangan data existing.
- [x] Regresi: `php artisan test` — 37 passed, 3 failed (pre-existing, field `frekuensi` di
  `KpiIndividuValidasiTest`, dari commit `d0082fc` sebelum sesi ini, tidak terkait perubahan ini).

### Irisan F (selesai + teruji) — Penghapusan Total Modul SKI

Dikonfirmasi user: modul SKI (review 360 lama, Fase 2) sudah digantikan sepenuhnya oleh
KPI Individu yang sekarang. Bukan sekadar rename label — modul dihapus total dari kode.
Keputusan: **tabel database SKI TIDAK di-drop** (reversibel, data histori review lama tetap
ada kalau suatu saat dibutuhkan audit/komplain karyawan), hanya kode/route/UI yang dihapus.

- [x] **Dihapus**: 7 controller (`MasterSoalSkiController`, `StandarSkiController`,
  `MenilaiSkiController`, `PenilaianSkiController`, `VerifikasiSkiController`,
  `SkiEvidenceController`, `HasilPenilaianSkiController`), 9 model (`TipeSki`, `SoalSki`,
  `JawabanSki`, `StandarPegSki`, `MenilaiSki`, `PenilaianSki`, `PenilaianDetailSki`,
  `HasilPenilaianSki`, `SkiEvidence`), 5 Form Request (termasuk `SimpanJawabanPenilaianRequest`
  — nama generik tapi isinya 100% validasi SKI, dikonfirmasi lewat cek pemanggil sebelum
  dihapus), 1 service (`HasilPenilaianSkiQuery`), 1 export (`HasilPenilaianSkiExport`), 8 view
  (`resources/views/ski/**`), 1 test (`SkiVerifikasiTest`). Semua 4 route group `ski.*`
  (`ski.upload`, `ski.penilaian`, `ski.verifikasi`, `ski.master-soal`/`standar`/`menilai`/`hasil`)
  dihapus dari `routes/web.php`.
- [x] **Cross-reference dibersihkan** (ditemukan lewat riset agent sebelum eksekusi, supaya
  tidak ada broken link/500 error tersisa):
  - `TugasPendingCalculator` — method `tugasPenilaianBelumSelesai()`/`apakahApprover()`/
    `menungguVerifikasi()` (semua query `MenilaiSki`/`PenilaianSki`) dihapus, `totalPending()`
    disederhanakan jadi Soft Comp + KPI Individu saja. Ini krusial krn service ini jalan di
    SETIAP page load lewat `View::composer('layouts.app', ...)` di `AppServiceProvider` (badge
    notifikasi global) — kalau tidak dibersihkan, seluruh app akan 500.
  - `DashboardController` — hapus `isApprover`/`menungguVerifikasi` dari data yang dikirim ke view.
  - `dashboard.blade.php` — hapus card "Menunggu Verifikasi Anda", hapus `ski.hasil.index` dari
    menu admin, hapus seluruh section menu "SKI" (5 kartu), perbaiki teks deskripsi kartu
    "Reset Penilaian" (sebelumnya bilang "siklus SKI/Soft Comp", sekarang "siklus Soft Comp").
  - `layouts/app.blade.php` — hapus form search bar nav global yang nge-post ke `ski.standar.index`.
  - **`ResetPenilaianController`** — **bug ditemukan**: docblock-nya bilang "Scope pertama HANYA
    utk SoftComp", tapi implementasinya justru menghapus tabel `PenilaianSki`/
    `PenilaianDetailSki`/`HasilPenilaianSki` (SKI), bukan tabel Soft Comp — mismatch antara
    dokumentasi dan kode. Diperbaiki jadi benar-benar target `PenilaianSoftComp`/
    `PenilaianDetailSoftComp`/`HasilPenilaianSoftComp`, sesuai apa yang sudah diklaim UI-nya
    (dropdown "Jenis Penilaian" di `reset.blade.php` cuma punya 1 opsi: "SoftComp").
  - `SettingController` — `jumlahPenilaian` (hitungan penilaian di halaman Setting) dan
    `opsiPeriode()` (dropdown tahun) dipindah dari query `PenilaianSki` ke `PenilaianSoftComp`.
- [x] **Label "KKJ" di Soft Comp**: dicek ulang, sudah bersih di semua view (`soft-comp/**`,
  redesign UI/UX sesi sebelumnya sudah benar). Ditemukan 1 sisa: header kolom Excel export
  `HasilPenilaianSoftCompExport.php` masih "Nilai KKJ" — diperbaiki jadi "Nilai Soft Comp".
  Field internal (`nilai_kkj`, `kkj_soal` di JS/array key) dibiarkan apa adanya, bukan user-
  facing text. **Tidak disentuh**: "Nilai KKJ" di `hard-comp/hasil/*` — itu modul Hard Comp yang
  terpisah, istilah "KKJ" di situ nama formula skoring sendiri (`HasilHardCompQuery`), bukan
  sisa rename Soft Comp.
- [x] Verifikasi: smoke test HTTP nyata (bukan tinker, supaya bootstrap Laravel penuh) ke 6
  halaman utama (`/dashboard`, `/master-data/reset`, `/master-data/setting`,
  `/soft-comp/standar`, `/master-data/kenal-karyawan`, `/master-data/penilai-soft-comp`) — semua
  non-500. `php artisan route:list` tidak ada lagi `ski.*`. `php artisan test`: 35 passed
  (turun dari 37 krn 2 test `SkiVerifikasiTest` ikut terhapus, bukan regresi), 3 failed
  (pre-existing, tidak terkait — sama seperti sebelum Irisan F).
- [x] **Tidak dihapus (disengaja)**: migrasi tabel SKI (11 file) dan datanya di database —
  sesuai keputusan user, cuma kode yang dihapus. Komentar "pola sama seperti X" di beberapa
  file (`AtasanKaryawanController`, `LaporanKpiIndividuController`, dst) yang mereferensikan
  nama class SKI yang sudah tidak ada dibiarkan — itu docblock historis, tidak dieksekusi,
  tidak menyebabkan error.

### Irisan G (selesai + teruji) — Komposisi Penilai 5+3, Aturan Atasan/Komersial, Data Awal Kenal

Dikonfirmasi user: komposisi 8 slot penilai `softcomp:generate-penilai` diubah dari jatah kaku
2/3/3 jadi lebih fleksibel, plus 2 aturan khusus baru. Lihat `SIAPA-MENILAI-SIAPA.md` untuk
penjelasan lengkap ke pengguna non-teknis.

- [x] **3 jalur pemilihan penilai** di `GeneratePenilaiSoftComp.php`, dicek berurutan:
  1. Posisi atasan/manajerial (`jabatan.urutan <= 3`): 8 penilai **acak** dari seluruh karyawan
     aktif, tanpa cek eligibility "kenal". Dites: 2 pemanggilan `pilihPenilaiRandom()` berturut
     utk target sama menghasilkan susunan beda, membuktikan memang acak.
  2. Departemen Komersial dgn bawahan tercatat di `atasan_karyawan` (dibalik arah): penilai
     HANYA dari bawahan langsung, TIDAK dialihkan kalau <8 — meniru struktur berjenjang
     penjualan. **Prasyarat data belum terpenuhi**: `atasan_karyawan` utk struktur Komersial
     (VP Wilayah → Area Manager → Asisten Area Manager) belum diisi admin/SDM (sengaja tidak
     di-parse dari teks jabatan yg tidak terstruktur) — jalur ini baru aktif begitu data itu
     ada, sementara fallback ke jalur 3. Dites pakai data sintetis dlm transaction yg
     di-rollback (tidak menyentuh data nyata): hasil persis N bawahan, tidak dialihkan.
  3. Aturan umum (selain 1 & 2): 5 slot gabungan Atasan+Rekan Departemen (atasan diprioritaskan
     isi duluan) + 3 slot Lintas Departemen 1 Direktorat, dgn pengalihan sisa jatah antar 2
     kelompok kalau salah satu kekurangan kandidat (mekanisme sama seperti versi 2/3/3
     sebelumnya, cuma jadi 2 kelompok bukan 3).
- [x] **Bug ditemukan+diperbaiki**: `kenal_karyawan` sempat 0 baris sama sekali di seluruh
  sistem (belum pernah diisi admin) — akibatnya kelompok Lintas Direktorat SELALU kosong dan
  teralihkan total ke Rekan Departemen, jauh dari komposisi 5+3 yg diharapkan. Ditemukan lewat
  screenshot user: 1 karyawan (Bagus Yulianto) dapat 8/8 penilai tapi semuanya dari departemen
  sendiri, 0 dari lintas direktorat.
- [x] **Fix**: command baru `php artisan kenal:generate-selevel` (`GenerateKenalSelevel.php`)
  mengisi data awal `kenal_karyawan` sekali-jalan — 2 karyawan beda departemen tapi 1 direktorat
  dianggap otomatis kenal kalau level jabatan sama/berdekatan (selisih `jabatan.urutan` ≤1,
  bisa diubah `--selisih=N`). `KenalKaryawan::kenal()` TIDAK diubah -- murni isi data spt admin
  isi manual, baris hasilnya tetap terlihat/bisa dihapus di UI Relasi Kenal Karyawan. Dijalankan
  1x di data 235 karyawan: 3.942 pasangan baru.
- [x] Setelah data kenal terisi, 231 dari 235 assignment `PenilaiSoftComp` periode 2026
  di-generate ulang (dihapus lalu `softcomp:generate-penilai` dijalankan lagi) supaya
  komposisinya mencerminkan data kenal yang baru. **4 assignment dikecualikan** (tidak ikut
  dihapus) krn sudah terkait sesi `PenilaianSoftComp` sungguhan, 3 di antaranya sudah selesai
  dinilai (`tersimpan='y'`) — menghapusnya akan memutus acuan sesi yang sudah berjalan/selesai.
- [x] Verifikasi: kasus Bagus Yulianto (screenshot user) di-generate ulang, hasil baru tepat
  5 Atasan+Dept + 3 Lintas Direktorat = 8/8, sesuai komposisi yang diminta. Performa tetap
  terjaga (~1.4 detik utk 231-232 karyawan, baik `generate-penilai` maupun
  `kenal:generate-selevel`). `php artisan test`: 35 passed, 3 failed pre-existing tidak terkait.
- [x] **Bug ditemukan+diperbaiki (lanjutan)**: `atasan_karyawan` cuma py 6 baris dari 235
  karyawan (kelompok "Atasan" di komposisi 5+3 nyaris selalu kosong), dan 5 dari 6 baris itu
  nyasar ke NIK `T2115300` (Erfan lama, sudah dihapus jauh sebelumnya — sama kasusnya dgn
  `ATASAN2-SPI` yg sempat diperbaiki, ternyata masih ada sisa 5 baris lain yg belum ikut
  diperbaiki). Diperbaiki: `T2115300` → `2115300` di 5 baris tsb (dicek dulu tidak ada
  duplikat sebelum update). Hasil akhir 6 baris `atasan_karyawan` semuanya valid & masuk akal
  sesuai diagram: Erfan (SVP SPI) jadi atasan 5 staf SPI, "Staf Utama Direktorat Utama" jadi
  atasan Erfan. **Belum dikerjakan** (di luar scope, keputusan desain terpisah): mengisi
  `atasan_karyawan` utk 229 karyawan sisanya yg belum py atasan tercatat sama sekali — desain
  awal tabel ini sengaja dipisah dari struktur organisasi (lihat komentar migrasi), jadi tidak
  di-generate otomatis dari jenjang jabatan tanpa keputusan eksplisit lebih dulu.

---

## Laporan Penilaian Gabungan (PAK) — selesai + teruji (26 Agustus 2026)

Fitur yang sebelumnya ditunda ("baru relevan setelah Fase 3/4 ada", lihat Fase 2 di atas) —
dibangun setelah Hard Comp (Fase 3) dan Soft Comp (Fase 4) sama-sama sudah production-ready.
Port `hasilPAK.php`/`raportAdmin.php`/`raportus.php` dari sistem lama.

### Klarifikasi formula (dikonfirmasi user, bukan tebakan)

- **Bobot dipertahankan sama persis kode lama**: `Nilai PAK = (KPI x 0.7) + (Soft Comp x 0.2)
  + (Hard Comp x 0.1)`, skala akhir **0-4 (seperti IPK)** — slot "SKI x 0.7" di rumus asli
  digantikan **KPI Individu** (SKI sudah dihapus total dari sistem ini sejak Fase 2).
- **KPI Individu diukur beda cara dari 2 komponen lain**: persentase pencapaian (0-100%),
  BUKAN skor 1-4 langsung dari penilai manusia spt Soft/Hard Comp. Sempat ditanyakan ke user
  apakah perlu breakpoint kategori (mis. >90%=skor4, >80%=skor3, dst mengikuti pola A/B/C/D
  kode lama) — **user menegaskan TIDAK, persentase capaian langsung diskalakan proporsional**
  ke 0-4 (bagi 100, kali 4), sama persis cara Hard Comp menskalakan skor mentahnya. Tidak ada
  breakpoint kategori di tengah, murni proporsional linear.
- **Ditemukan & diperbaiki saat implementasi (bukan permintaan user, tapi krusial)**: Soft
  Comp `nilai_kkj` skalanya **0-5** (sejak migrasi opsi jawaban 4→6 pilihan,
  `SoftKkjScoreCalculator::MAKS_SKALA`), bukan 0-4 spt Hard Comp. Field `pak_20` yang sudah
  ada di `SoftKkjScoreCalculator` (`nilai_kkj x 0.2`) belum dinormalisasi — kalau dipakai apa
  adanya, kontribusi maksimal Soft Comp jadi 1.0 (5x0.2) bukan 0.8 (4x0.2), dan Nilai PAK akhir
  bisa lebih dari 4. **Diperbaiki**: `nilai_kkj` Soft Comp dinormalisasi dulu ke 0-4
  (`/5 x 4`) sebelum dikali bobot — field `pak_20` lama sengaja TIDAK dipakai di sini, formula
  dihitung ulang dari `nilai_kkj` mentah supaya skala benar-benar konsisten 0-4 di seluruh
  komponen.

### Yang dibangun

- [x] `App\Services\NilaiPakCalculator` — service baru menggabungkan 3 service yang sudah
  ada (`KpiScoreCalculator::hitungTotalKaryawan()`, `SoftKkjScoreCalculator::nilaiAkhir()`,
  `HasilHardCompQuery::detailPerTipe()`), TIDAK ada tabel baru — Nilai PAK dihitung on-the-fly
  dari data yang sudah tersimpan di ketiga modul, sama pola dgn `HasilHardCompQuery` yang juga
  tidak pakai SQL view. `hitungSatuKaryawan()` (detail 1 orang) + `rekapSemuaKaryawan()`
  (rekap semua karyawan aktif non-admin, dipakai laporan) + `kategori()` (A/B/C/D, breakpoint
  3.6/3.2/2.8 sama persis `hasilPAK.php`, TANPA bug switch-string sistem lama yg bikin semua
  baris jadi "A" — pakai `match(true)` konsisten dgn `HasilHardCompQuery::kategori()`).
- [x] `App\Http\Controllers\LaporanNilaiPakController` (route `role:admin`, prefix
  `laporan/nilai-pak`) — index, rekap (data JSON tabel), detail (drill-down 1 pegawai,
  breakdown kontribusi tiap komponen), exportPdf, exportExcel. Pola identik
  `HasilHardCompController` (dicontek, bukan didesain dari nol).
- [x] `App\Exports\LaporanNilaiPakExport` + view `laporan/nilai-pak/index.blade.php` (tabel
  rekap + panel drill-down inline) + `laporan/nilai-pak/pdf.blade.php` (pakai `layouts.pdf`
  yang sudah ada, sama seperti export Hard Comp).
- [x] Card "Laporan Gabungan Soft, Hard & KPI" di dashboard admin — sebelumnya "Segera Hadir"
  (opacity 60%, tidak bisa diklik) di section terpisah, sekarang dipindah jadi item ke-4 di
  "Modul Utama" dgn link aktif ke `laporan.nilai-pak.index`. Section "Segera Hadir" dihapus
  total dari dashboard krn sekarang tidak ada item lain di situ.
- [x] Karyawan yang belum punya data lengkap di ketiga komponen TETAP ditampilkan di rekap
  (nilai komponen kosong = `null`/'-', kontribusinya 0) — supaya admin tahu siapa yang belum
  lengkap datanya, BEDA dari `HasilHardCompQuery`/`SoftKkjScoreCalculator` yang sengaja
  menyembunyikan baris tanpa hasil sama sekali (perilaku itu tetap dipertahankan di modul
  masing-masing, cuma laporan gabungan ini yang beda kebutuhannya).

### Verifikasi

- `NilaiPakCalculatorTest.php` (3 skenario, permanen): karyawan dgn KPI 100% (bobot 100,
  capaian Q4 100%) + Soft Comp nilai_kkj=4/5 + Hard Comp skor penuh (nilai_kkj=4/4) →
  kpi_skala4=4.0, kontribusi 2.8 (4x0.7); soft_skala4=3.2 (4/5x4), kontribusi 0.64 (3.2x0.2);
  hard_kontribusi=0.4 (4x0.1); **Nilai PAK = 3.84, kategori A** — dihitung manual dulu sebelum
  nulis test, angka cocok persis. Karyawan tanpa data sama sekali → semua komponen null,
  Nilai PAK 0, kategori D (bukan error). Halaman admin-only: admin 200, non-admin 403.
- Verifikasi visual Playwright: halaman termuat tanpa error console, tabel/filter/tombol
  export tampil sesuai desain (data kosong di DB dev wajar, fitur baru belum ada karyawan yang
  lengkap 3 komponennya sekaligus di periode berjalan).
- `php artisan test` (full suite): 56 passed (naik dari 55), 3 failed pre-existing tidak
  terkait (`KpiIndividuValidasiTest`, field `frekuensi`) — tidak ada regresi baru.

---

## Fase 5 — Retire Aplikasi Lama

- [ ] Pastikan semua modul (KPI Individu, Hard, Soft) sudah berjalan penuh di Laravel minimal 1 periode penilaian. Modul SKI sudah dihapus (digantikan KPI Individu), tidak lagi jadi kriteria.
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

---

## Panduan Kerja & Riwayat Keputusan (Arsip)

> Dipindahkan dari `LANGKAH-SELANJUTNYA.md` (dihapus, digabung ke sini). **Tabel status per-fase
> di file itu SUDAH BASI** (ditulis jauh sebelum Irisan D-G di atas) dan sengaja tidak dibawa —
> untuk status terkini, rujuk checklist per fase di atas, bukan bagian ini. Yang dipertahankan
> di sini cuma keputusan & fakta yang masih berlaku, sebagai riwayat kenapa sesuatu dibangun
> seperti sekarang.

### Rumus Outlier Soft Comp — Keputusan Terkonfirmasi

Di `filterOutlier.php` (kode lama) ada fungsi buang nilai ekstrem sebelum dirata-rata. Kalau
semua penilai memberi nilai **sama persis**, kode lama memakai batas fallback `±2` — tanpa
penjelasan kenapa angkanya 2. Karena skala nilai di sistem ini cuma **1-4**
(`jawaban_soft_comp.bobot`), batas `±2` lebih lebar dari skala itu sendiri, jadi aturan
buang-outlier **tidak pernah aktif** di kode lama — bug tersembunyi yang tidak disadari.

**Keputusan pemilik produk (2026-08-10)**: batas fallback diganti dari `±2` menjadi **`±0.5`**.
Pada skala 1-4, artinya "kalau penilai sudah bulat sepakat, nilai berapa pun yang menyimpang
dibuang" — `[3,3,3,3,4]` menghasilkan 3.0 (nilai 4 dibuang), bukan 3.2 seperti kode lama.
Pengali `1.5×IQR` untuk kasus penilai tidak sepakat tidak berubah. Implementasi:
`app/Services/OutlierCalculator.php` (const `TOLERANSI_SAAT_SERAGAM`) +
`tests/Unit/OutlierCalculatorTest.php`. Kalau penilai kurang dari 4 orang, sistem tidak membuang
apa pun (dipertahankan dari kode lama, disengaja). Nilai 0 dianggap "tidak menilai" dan
diabaikan (dipertahankan, dikonfirmasi disengaja).

**Masih terbuka**: konfirmasi tertulis dari SDM soal asal-usul aturan "buang nilai ekstrem" ini
sendiri (kenapa ada aturan ini sama sekali, bukan cuma soal angkanya) — belum ada jawaban.

### Bug & Jebakan di Sistem PHP Lama (Jangan Ditiru)

- **Jebakan nama "SoftComp"** (historis, sudah tidak relevan lagi setelah SKI dihapus — lihat
  Irisan F): modul SKI di kode lama sempat di-rename di tampilan jadi "KPI SoftComp", padahal
  bukan modul Soft Competency (KKJ) yang sebenarnya. Sumber kebingungan besar waktu itu; sudah
  tidak jadi masalah karena SKI sudah dihapus total dari Laravel.
- Urutan penilai ditentukan `GROUP_CONCAT` tanpa urutan pasti → siapa jadi "penilai1" bisa
  berubah-ubah tiap kali diproses ulang.
- `penilai9`/`penilai10` ditulis tapi tidak pernah dibaca saat menghitung nilai — nilainya
  hilang diam-diam. Ini salah satu alasan skema Laravel yang baru (`penilai_1..8`, lalu
  ditambah cap 10x-jadi-penilai di Irisan E) sengaja **tidak** meniru kolom melebar
  `penilai1..10` — satu baris per penilai, bukan satu kolom per penilai, supaya menambah
  penilai baru tidak perlu ubah struktur tabel.
- Satu halaman menghitung 8 penilai, halaman lain menghitung 10 → status "sudah lengkap" bisa
  tidak konsisten antar halaman.
- Laporan "Sukses: N / Gagal: M" di proses penilaian salah hitung.
- `hap.php` menghapus dari tabel `prosespenilaian2`, tapi file lain memakai `proses_penilaian2`
  — salah satu pasti tidak berfungsi (lihat juga lampiran asumsi skema di bawah).
- Keamanan: hampir semua query di PHP lama menyisipkan input user langsung ke SQL (rentan SQL
  injection), server-nya publik — risiko nyata yang terpisah dari pekerjaan migrasi, sebaiknya
  disampaikan ke pemilik server kalau belum.

### Aturan yang Disepakati untuk Versi Laravel (berlaku sepanjang proyek)

- Nama tabel bersih tanpa akhiran `2` (beda dari skema produksi lama yang punya duplikat
  `tabel`/`tabel2`).
- Nilai standar (Std) diisi otomatis dari jenjang jabatan (`jabatan.urutan`), **bukan**
  menebak dari teks nama jabatan seperti sistem lama — lihat `StandarSoftComp::usulanStd()`.
- Jangan hapus kode PHP lama sampai Fase 5 — itu jalur rollback cepat kalau ada masalah.
- Model Eloquent dibuat **just-in-time** per fase, jangan bikin banyak model sekaligus di depan.

---

## Import KPI Individu dari Excel HR (31 Agustus 2026)

Developer minta cara masukin data KPI Individu langsung lewat kode (bukan input manual satu-satu
lewat form dashboard), berdasarkan 4 file Excel resmi HR yang baru diunduh ke folder Downloads.
Dibuatkan Artisan command baru `app/Console/Commands/ImportKpiIndividuExcel.php`
(`php artisan kpi:import-excel {file} [--format=section|flat] [--dry-run] [--nik-override=...] [--skip-sheet=...] [--stop-before-row=...]`)
yang parsing formulir Excel per-karyawan (1 sheet = 1 orang) dan insert ke `kpi_individu`.

**Semua 3 file form individu SELESAI & terverifikasi (844 baris KPI, 42 karyawan unik, semua
total bobot tepat 100%):**
- **Departemen Administrasi Keuangan** — 13 orang, 227 baris. Format `--format=section` (3
  section per sheet: KPI CASCADE / KPI STRATEGIS UNIT / KPI WAJIB, kolom A-Q).
- **Daan dan Inbound** — 15 orang (semua sheet), ~345 baris. Format `--format=flat` (1 section
  polos "KPI 2026", kolom geser A-M, tanpa KPI Wajib). 5 sheet grup "Inbound" (lihat di bawah)
  perlu `--stop-before-row=35` karena baris 35 ke atas di sheet itu ternyata KPI milik jabatan
  lain yang salah tertempel (bukan bagian tanggung jawab kelima orang ini).
- **Outbond Logistik** — 8 orang baru + 1 dilewati otomatis (Sri Sugiarti/TP97187, SVP Rantai
  Pasok, sudah punya data KPI dari file Daan-Inbound karena dia lintas divisi), ~168 baris.
  Format `--format=flat`, semua 9 sheet TIDAK PUNYA KOLOM NIK sama sekali di Excel (cuma nama)
  — NIK dicocokkan manual lewat pencarian nama ke tabel `users`, dikonfirmasi satu-satu ke
  user sebelum diberikan lewat `--nik-override="Nama Sheet=NIK"` per sheet.

**Kasus "5 sheet grup Inbound" — SUDAH TUNTAS, dicatat sbg contoh cara diagnosis serupa nanti:**
Awalnya diduga baris KPI duplikat nomor (tebakan pertama) lalu diduga 2 blok tanggung jawab
digabung tanpa penyesuaian bobot (tebakan kedua, kelima sheet identik: blok "Pengelolaan Gudang
Bahan Baku" baris 11-34 total 100% VALID milik jabatan ini, ditambah blok "Pengadaan Barang/Jasa"
baris 35-42 total 51% yang TERNYATA bukan tanggung jawab jabatan ini sama sekali — user
menghitung manual dan hasilnya pas 100% kalau blok Pengadaan itu dibuang total, bukan
diproporsi-ulang). Kesimpulan akhir: blok Pengadaan salah tertempel dari sheet jabatan lain saat
HR menyusun form (kemungkinan besar copy-paste keliru), diimport dengan
`--stop-before-row="Nama Sheet=35"` per sheet supaya baris 35 ke atas tidak ikut ter-parse.
**Pelajaran untuk kasus serupa**: kalau total bobot Excel tidak cocok dengan footer yang
tertulis, jangan asumsikan sendiri caranya benerin (proporsi ulang vs buang blok) — minta user
hitung manual dari baris mana ke baris mana, baru cocokkan persis ke pemotongan baris yang
tepat.

**`01. Formulir Cascading KPI (VAM) - Dep. Rantai Pasok (ALL).xlsx`** — SUDAH DICEK, **tidak
perlu diimport**. Formatnya matriks alignment (banyak orang berdampingan horizontal per baris,
kolom E/I/M/Q dst tiap blok = 1 orang), bukan form 1-orang-1-sheet. Diverifikasi isi & bobotnya
SAMA PERSIS dengan data yang sudah masuk dari file Daan-Inbound & Outbond Logistik (dicek
silang: NIK TP09215/TP97192 & KPI "On Time Delivery Supply" bobotnya identik antara VAM dan
data yang sudah diimport). File ini murni laporan visual "siapa nurunin KPI ke siapa" untuk
dokumentasi cascading korporat, bukan sumber data tambahan.

**Susulan (31 Agustus 2026, file terpisah `FINAL 02. Formulir KPI Individu - SPI (1) (1) (1).xlsx`):**
Departemen Satuan Pengawas Internal — 5 dari 6 orang ternyata SUDAH pernah diimport sebelumnya
(idempotent, otomatis di-skip). 1 orang yang belum: **Erfan Sucahyo Lukito (NIK `2115300`,
SVP Satuan Pengawas Internal)** — 20 KPI, bobot 100%, sekarang sudah masuk.

Ditemukan 2 hal teknis dari kasus ini, keduanya sudah ditangani di command:
1. Sheet `Form ESL` menggabung "Nama / NIK" dlm 1 sel C4 (`": Erfan Sucahyo Lukito / T 2115300"`)
   padahal format sheet-nya `section` (spt Administrasi Keuangan yg biasanya C4/D4 terpisah).
   Command sekarang punya fallback: kalau D4 kosong tapi C4 mengandung `/`, otomatis pecah dari
   situ (lihat `parseSheet()`).
2. NIK Erfan ditulis `"T 2115300"` di Excel (prefix huruf T + spasi), sedangkan NIK-nya di
   database (dipakai luas, 5 relasi `atasan_karyawan`) adalah `"2115300"` (murni angka, tanpa
   T). **Dicek dulu apakah prefix T itu valid** — ternyata ADA 2 user lain di sistem dgn pola
   NIK serupa (`T484823` Sigit Pribadi/Direktur Keuangan, `T434800` Widodo Heru
   Sulistyo/Direktur Utama), jadi bukan mustahil. Tapi user MENGKONFIRMASI tidak yakin NIK asli
   Erfan yang benar, jadi **NIK di database dibiarkan `2115300` apa adanya** (tidak diubah jadi
   `T2115300`), Excel-nya diimport pakai `--nik-override="Form ESL=2115300"` supaya cocok dgn
   data existing. **Kalau nanti ada info pasti dari HR bahwa NIK asli Erfan seharusnya
   `T2115300`**, perlu migrasi NIK hati-hati (update `users.nik` + semua baris
   `atasan_karyawan.atasan_nik`/`karyawan_nik` yg mereferensikan `2115300` + `kpi_individu.karyawan_id`
   yg baru diimport) — BUKAN sekadar ganti 1 kolom, karena NIK dipakai sbg kunci logis di
   banyak tabel tanpa foreign key formal.

**Semua 4 file Excel awal + file susulan SPI sudah selesai diproses (864 baris KPI, 43 karyawan
unik, semua total bobot tepat 100%) — tidak ada lagi yang tertunda dari sesi ini.**

**Keputusan mapping yang dikonfirmasi user, dipakai sebagai acuan kalau lanjut ke file lain:**
- `tipe_validitas` = `DOKUMEN` untuk SEMUA baris (semua KPI dinilai dari dokumen/evidence yang
  diupload, bukan otomatis dari sistem).
- Format section: KPI CASCADE → `tipe_kpi='Teknis Unit Kerja'`, `tipe_cascade='Parent Cascading'`;
  KPI STRATEGIS UNIT → `tipe_kpi='Teknis Individu'`, `tipe_cascade='Direct'`; KPI WAJIB →
  `tipe_kpi='Kepemimpinan'`, `sub='KPI Wajib'`, `bobot=0`, anotasi `[Reward/Punishment]
  [Individual/Perusahaan/Departemen]` digabung ke akhir teks `definisi` (dibaca balik oleh UI
  lewat regex, lihat `ekstrakRewardPunishment()` di `resources/views/kpi/index.blade.php`).
- Format flat: semua baris `tipe_kpi='Teknis Unit Kerja'`, `tipe_cascade='Direct'` (tidak ada
  pemisahan section di Excel-nya).
- Baris berbobot tapi detail (definisi/formula/frekuensi) belum diisi HR di Excel: tetap
  diimport dengan `frekuensi` default `Monthly` (paling umum), bukan di-skip — karena bobotnya
  nyata dan harus ikut terhitung ke total 100%.
- `target` diambil dari `getFormattedValue()` (bukan `getValue()`) supaya sel format persen di
  Excel (nilai mentah `1.0`) tampil `"100%"` sesuai yang terlihat manusia, bukan angka mentah
  yang salah.

**Perbaikan UI terkait** (di `resources/views/kpi/index.blade.php` dan
`app/Http/Controllers/KpiIndividuController.php`), ditemukan saat data Excel asli mulai
menampilkan kasus yang sebelumnya tidak pernah terlihat karena datanya masih kosong:
- "Lihat rumus lengkap" sekarang menampilkan `formula_penilaian` (rumus & kriteria penilaian
  ASLI dari kolom Formulasi/Kriteria Excel, termasuk threshold skor 4-1), bukan cuma rumus
  Achievement/Kontribusi generik sistem — field ini sebelumnya tersimpan tapi tidak pernah
  ditampilkan ke karyawan.
- Kartu KPI Wajib sekarang punya tampilan sendiri (`renderKartuWajib()`), terpisah dari kartu
  KPI biasa — badge Reward/Punishment ditampilkan (diekstrak dari anotasi di `definisi`), badge
  status approval "Disetujui" dihilangkan (KPI Wajib tidak melalui alur approval), dan
  tombol Lihat/Edit/Upload Evidence tidak ditampilkan (KPI Wajib adalah indikator tetap, bukan
  sesuatu yang diisi/diedit per-karyawan).
- Kolom "Target" yang isinya teks (mis. `"Rp. 10,20 Miliar"`, `"3.65"`) sebelumnya dipaksa
  `parseFloat().toFixed(0)+'%'` di kartu KPI, jadi tampil `"NaN%"` — diperbaiki tampilkan teks
  apa adanya.

**Susulan (1 September 2026) — 6 file Excel baru ditemukan di folder Downloads, mencakup
departemen yang sebelumnya tercatat "belum ada data" (Riset & Pengembangan) + departemen baru
(SDM & Umum, SPM PPM, Hukum & Tata Kelola):**

Ditemukan struktur file baru yang beda dari 4 file awal — section (KPI CASCADE/KPI STRATEGIS
UNIT/KPI WAJIB) sama seperti format `section` lama, TAPI posisi kolomnya di posisi `flat`
(A-L, bukan A-Q). Ditambahkan **`--format=section-flat`** baru ke
`ImportKpiIndividuExcel.php` untuk menangani ini (section + kolom flat sekaligus), plus:
- Section baru **KPI OPERASIONAL** (muncul di SPM PPM & Hukum/Tata Kelola, sejajar KPI
  Strategis Unit) — dipetakan identik dgn KPI STRATEGIS UNIT (`tipe_kpi='Teknis Individu'`,
  `tipe_cascade='Direct'`, `sub='KPI Operasional'`).
- Varian nama section WAJIB **"KPI WAJIB / PBI ±10%"** dikenali sbg alias `SECTION_WAJIB`.
- Baris **"SUB TOTAL KPI"** (isi kolom Bobot cuma formula `=SUM(...)`, bukan data) & baris
  **"PERSPEKTIF ..."** (sub-judul kelompok, mis. "PERSPEKTIF FINANCIAL") dilewati sbg
  sentinel, bukan diproses jadi baris KPI atau dianggap section baru.
- **Baris "induk" kelompok tanpa bobot sendiri** (mis. "5 Manajemen Risiko Perusahaan",
  "Sustainable Financial Position" — detail sebenarnya ada di sub-baris huruf a/b/c di
  bawahnya) di-skip otomatis: kalau kolom Bobot MAUPUN Target sama-sama kosong, baris itu
  dianggap judul kelompok, bukan KPI. Baris WAJIB dikecualikan dari filter ini (memang selalu
  `bobot=0`/`target=null` by design, bukan tanda baris kosong).
- **Sheet yang semua barisnya kosong** (section terdeteksi tapi 0 baris KPI valid & 0
  warning) otomatis di-skip dgn pesan error `"Sheet belum diisi HR"`, bukan diimport diam-diam
  jadi 0 KPI.

**Hasil per file:**
- **SDM & Umum** (`01.02 DRAFT - Penetapan KPI Individu th 2026 - Bagian SDM & Umum
  (030726).xlsx`) — 7 karyawan, semua total bobot tepat 100%, **SUDAH diimport**. Sheet
  "VAM VP SDM & Umum to All" (cascading strategy) & "JADWAL" (bukan data karyawan) otomatis
  dilewati (NIK kosong).
- **SPM PPM** (`02. Formulir KPI Individu SPM PPM 2026.xlsx`) — 6 karyawan, semua total bobot
  tepat 100%, **SUDAH diimport**. Sheet "Sheet2" (bukan data karyawan) dilewati.
- **Hukum & Tata Kelola** (`form KPI Bagian Hukum dan Tata Kelola - Compile.xlsx`) — **DITUNDA,
  BELUM diimport**. Dari 11 sheet karyawan: 4 orang (SEPTIAN 71%, SHOLIHAH/ZAKI/ANTON/ALI 94%,
  VEBBY 11%) total bobotnya belum 100% (data HR belum lengkap), dan 4 orang (RAHMA, RIZKY, AYU,
  LAILA) NIK-nya kosong sama sekali di Excel. Perlu HR lengkapi dulu sebelum diimport — command
  sudah siap (`--format=section-flat`), tinggal jalankan lagi kalau file revisi sudah ada.
- **Riset & Pengembangan** (`2. Formulir KPI Individu Departemen Riset & Pengembangan.xlsx`) —
  **DITUNDA, BELUM diimport, TIDAK cocok dgn parser manapun**. Strukturnya TIDAK KONSISTEN:
  sebagian sheet (SVP ATM, SVP TAR) kolom C=Definisi terisi normal (mendekati format section
  A-Q lama), sebagian sheet lain (SPV HHS, AVP AWS, VP AWS, dst) punya baris-baris tertentu
  dengan kolom C kosong/geser sehingga Definisi sebenarnya ada di kolom D, dst — pergeserannya
  beda-beda BAHKAN dalam 1 sheet yang sama (per-baris, bukan per-sheet/per-file). Beberapa sheet
  (SPV HHS, SPV MF) juga kosong total (bobot & frekuensi semua baris kosong — form belum diisi
  HR). **Perlu dicek/dirapikan manual ke sumbernya dulu** sebelum bisa diimport otomatis —
  terlalu berisiko data terbaca salah kolom tanpa ada warning yang kelihatan kalau dipaksa
  parsing otomatis.
- File "VAM..."/"STRUKTUR 1"/"STRUKTUR 2" di semua file baru: cascading strategy top-level
  (bukan data per-karyawan), otomatis dilewati (NIK kosong) — konsisten dgn pola file VAM lama
  yang sudah dikonfirmasi bukan sumber import.

**Departemen yang masih kosong setelah sesi ini**: Komersial, Produksi (kecuali yang sudah masuk
dari SPM PPM/Rantai Pasok), Riset & Pengembangan (ditunda, lihat di atas), Hukum & Tata Kelola
(ditunda, lihat di atas).

---

## Lampiran: Asumsi Skema Database Produksi (Belum Terverifikasi)

> Dipindahkan dari `ASUMSI-SKEMA-PRODUKSI.md` (dihapus, digabung ke sini). **Status masih sama
> seperti sebelumnya: TIDAK ADA akses ke database produksi** — semua asumsi di bawah disimpulkan
> murni dari membaca query SQL di kode PHP lama, bukan dari data produksi asli. Ini pengganti
> sementara untuk item "Audit database produksi" di Fase 0 di atas, supaya coding struktur/skema
> bisa jalan tanpa menunggu akses produksi — **bukan** dasar untuk migrasi data sungguhan.

**Aturan penetapan asumsi** (urut prioritas, dipakai karena tidak ada data untuk dicek langsung):
1. Tabel yang dipakai di alur login (`confirm_login.php`) dan file paling aktif dianggap
   "menang" — paling mustahil dead code karena dipakai tiap kali user login.
2. Kalau ada 2 varian nama tabel dan salah satu dipakai jauh lebih banyak file, yang lebih
   banyak dipakai dianggap aktif.
3. Kalau ragu, tabel bersuffix `2` menang atas versi legacy singular (pola konsisten di seluruh
   eksplorasi: `pegawai2` dipakai login, `pegawai` tidak).

**Tabel yang diasumsikan aktif** (dipakai sebagai basis migration Laravel):

| Domain | Tabel diasumsikan aktif | Alasan | Diasumsikan dead/legacy |
|---|---|---|---|
| Pegawai | `pegawai2` | Dipakai `confirm_login.php` | `pegawai` |
| Jabatan | `jabatan2` | Dipakai `confirm_login.php` | `jabatan`, `jabatan1` |
| Departemen | `departemen2` | Dipakai `confirm_login.php` | `departemen` |
| Setting | `setting2` | Dipakai `confirm_login.php` (periode/kuartal aktif) | `t_setting_nilai` |
| Soal SKI | `soal_ski2` | Dipakai `master_soal_ski.php`, `getDataTargetSKI.php` | `soal_ski` |
| Jawaban SKI | `jawaban_ski2` | Dipakai bersamaan `soal_ski2` | `jawaban_ski` |
| Standar SKI | `standarpeg_ski2` | Dipakai `getDataTargetSKI.php`, `t_standar_ski.php` | `standarpeg_ski` |
| Evidence SKI | `jawab_ski_pegawai` | Satu-satunya nama ditemukan | — |
| Evidence Kewajiban | `jawab_ski_kewajiban` | Sama seperti di atas | — |
| Assignment penilai SKI | `menilai_ski` | Dipakai `app_ski.php`, `verifikasi_ski.php` | — |
| Proses penilaian SKI | `proses_penilaian_ski2` | Dipakai `verifikasi_nilai_ski.php` | — |
| View hasil SKI | `vw_hasilnilai_ski` | Dipakai `detailNilai_ski.php`, export | — |
| **Hard Competency** | **`penilaian_hard`** (DUGAAN) | Konvensi snake_case konsisten — **risiko tertinggi di seluruh lampiran ini, tidak bisa dipastikan dari kode saja** | `penilaianHard`, `penilaianhard` |
| View hasil Hard | `vw_hasilnilaiHard` | Nama persis ditemukan di export | — |
| **Soft/KKJ proses** | `proses_penilaian2` (DUGAAN) | Pola suffix `2` konsisten | `prosespenilaian2` |
| View hasil Soft | `vw_hasilnilai` | Dipakai `fungsiNilai.php` (`hitungSoftKKJ`) | — |

**Paling tidak pasti** (perhatian ekstra saat audit produksi nanti):
1. `penilaian_hard` vs `penilaianHard` vs `penilaianhard` — 3 varian ejaan/casing di 14 file
   berbeda. MySQL case-insensitive di Windows tapi case-sensitive di Linux — kalau server
   produksi Linux, salah pilih casing = error langsung.
2. `proses_penilaian2` vs `prosespenilaian2` — sama, tidak bisa dibedakan dari kode saja.
3. `soal_ski_wajib` — muncul di `upload_kewajiban_data.php` dengan indikasi bug (hasil query
   di-print salah kolom saat eksplorasi awal), kemungkinan tabel setengah jadi. Diasumsikan
   **tidak dipakai** sbg sumber kebenaran boundary indicator (modul KPI Individu pakai skema
   `boundary_indicator` sendiri, independen dari tabel ini).

**Implikasi untuk migration Laravel**: migration modul SKI (Fase 2, sekarang sudah dihapus lagi
di Irisan F) dibuat mengikuti asumsi di atas — risiko rendah karena `soal_ski2`/dst konsisten di
banyak file aktif. Migration Hard Competency (Fase 3, belum dimulai) dan Soft/KKJ (Fase 4) kalau
menyentuh nama tabel legacy harus pakai nama kerja sementara + ditandai eksplisit sbg dugaan,
**bukan** nama final — jangan pernah migrasi data sungguhan berdasarkan lampiran ini saja.

**Cara verifikasi begitu akses produksi didapat**:
```sql
-- 1. Tabel mana yang benar-benar dipakai (kosong = kemungkinan mati)
SELECT table_name, table_rows FROM information_schema.tables
WHERE table_schema = DATABASE() ORDER BY table_rows DESC;

-- 2. PALING PENTING: definisi view yang dipakai kalkulasi nilai, tapi TIDAK ADA di kode PHP
SHOW CREATE VIEW vw_hasilnilai;        -- Soft Competency
SHOW CREATE VIEW vw_hasilnilai_ski;    -- SKI
SHOW CREATE VIEW vw_hasilnilaiHard;    -- Hard Competency

-- 3. Ejaan tabel Soft Comp yang benar (kode lama pakai 2 ejaan berbeda)
SHOW TABLES LIKE '%penilaian2%';

-- 4. Varian nama tabel Hard (kode lama pakai 3 ejaan berbeda)
SHOW TABLES LIKE '%hard%';

-- 5. Cocokkan hitungan baris tiap pasangan legacy/2
SELECT COUNT(*) FROM pegawai;  -- bandingkan dengan
SELECT COUNT(*) FROM pegawai2; -- ulangi utk tiap pasangan di tabel asumsi di atas
```
Setelah dapat hasilnya: update tabel asumsi di atas dengan hasil sebenarnya, cari-ganti nama
tabel dugaan di migration Laravel yang relevan, lalu tandai lampiran ini sebagai
"Terverifikasi" atau hapus kalau semua baris sudah tervalidasi dan tidak berguna lagi sbg
riwayat.

---

## To Do Hari Ini (7 Desember 2026) — hasil audit semua akun

### Perbaikan sistem
- [ ] Tutup celah KPI/capaian macet kalau karyawan tidak punya atasan 2. Usulan: setelah atasan 1
  setuju, langsung teruskan ke admin (`AtasanKpiController::approve`, `PenilaianCapaianController`).
  Kena: Sigit Pribadi, Grastayana Suki, Guntur Sulistiawan, Ganda Pradikta.

### Perlu keputusan/konfirmasi SDM
- [ ] Tentukan atasan 1 untuk: Edi Wibowo, Daniar Rosyanti, Yayang Aritonang, Suhendro (sudah punya
  17 KPI aktif — paling mendesak), Wasit Aulawi, Widodo Heru Sulistyo (Direktur Utama).
- [ ] 11 orang total bobot KPI > 100% (tertinggi Noventy Nia Andono 149,66%, Ridlaly Mukhlis 140%).
- [ ] 13 orang total bobot KPI < 100% (terendah Mas Fadil 0%, Denny M. Taufik 2%, Wafiqul Widad 10%,
  Loita Datu Nindita 13%).
- [ ] 101 karyawan aktif belum punya KPI sama sekali.
- [ ] 26 orang punya KPI bernama dobel — cek satu per satu, sebagian bisa jadi sub-poin sah.
- [ ] Yayang Aritonang berakses atasan tapi tidak punya bawahan — benar atau perlu diubah?

## Laporan Hari Ini (7 Desember 2026)

### Selesai
- [x] Popup "Riwayat Keputusan" di halaman Menilai kini menulis "Beri Nilai" untuk Reviewer 1.
- [x] Cek ulang semua akun (peran, rantai atasan, KPI, capaian, angka dashboard, halaman utama).
  Temuannya ada di daftar "To Do Hari Ini" di atas.
- [x] Revisi: persetujuan atasan dipisah jadi **Approve KPI Karyawan** (usulan target) dan
  **Menilai KPI Karyawan** (capaian + evidence): dua card di dashboard, dua baris di bel notifikasi.
  Angka dihitung per orang.
- [x] Revisi lanjutan: tiap card sekarang membuka halamannya sendiri. **Progress Rekan** ada di halaman
  Menilai (kemudian dihapus, lihat revisi di bawah), **Riwayat** hanya di halaman Approve.
- [x] Tombol Reviewer 1 di halaman Menilai diganti dari "Approve" jadi **"Beri Nilai"**
  (Reviewer 2 tetap "Approve").
- [x] Dicek di browser sebagai atasan 1 dan atasan 2 di kedua halaman: judul dan tab sesuai, tanpa
  error JavaScript. Daftar usulan di Approve sebelumnya diuji di salinan database.
- [x] Tes otomatis: 78 lulus, 3 gagal (sudah gagal sebelum perubahan ini).
- [x] Langkah tes e2e disesuaikan dengan halaman dan nama tombol baru.
- Pembagian kerja revisi lanjutan: rencana dan review oleh Sonnet; coding dan testing oleh
  Gemini 4 Carbon (Medium) lewat Antigravity CLI.

### Belum
- [x] Revisi pemisahan Approve/Menilai di atas sudah di-commit (`5e1e496`). Revisi draft lalu kirim
  (di bawah) juga sudah (`f558bdb`).
- [ ] Menjalankan tes e2e. Dari baca kode, beberapa langkah lama kemungkinan gagal (sudah begitu
  sebelum revisi ini): mencari `#isiApprovePanel .border` dan `#modalApprove` yang tidak ada, dan
  klik Approve capaian Reviewer 2 tanpa membuka kartu karyawannya dulu.
- [ ] Teks keterangan di `tests/e2e/README.md` masih menyebut nama tab lama.
- [ ] Video panduan atasan (05 dan 06) masih menampilkan tampilan lama, perlu direkam ulang.
- [ ] Semua poin di "To Do Hari Ini" (celah tanpa atasan 2, data yang perlu keputusan SDM).

### Kendala / catatan
- Halaman Menilai belum punya riwayat, karena Riwayat yang lama hanya berisi persetujuan target KPI.
- Percobaan pertama Gemini terhenti karena izin terminal, lalu dijalankan ulang dalam dua tahap.
- Karyawan yang menunggu di dua jenis sekaligus dihitung di kedua card, jadi total di bel bisa naik.
  Perlu dikonfirmasi ke atasan apakah ini sesuai.
- Atasan yang hanya berperan Reviewer 2 melihat bagian "Sebagai Reviewer 1" yang kosong di atas daftarnya.
- Data asli belum punya usulan KPI yang menunggu approve (2.279 KPI sudah aktif), jadi card Approve
  akan tampil 0.

- Rentang skor sebagian KPI dari Excel janggal (mis. "Core & Supporting Talent Ratio": skor 1 = <70%,
  padahal skor 2 = 30%-<40%). Perlu dikoreksi SDM.

### Revisi karyawan: simpan draft lalu kirim

**Selesai**
- [x] Alur baru: karyawan klik **Simpan** per KPI (jadi draft, hanya terlihat oleh dia sendiri; tidak
  masuk ke atasan, admin, laporan, maupun skor). Setelah semua KPI di kuartal itu punya evidence,
  muncul tombol **Kirim ke Atasan**. Draft masih bisa diganti atau dihapus.
- [x] Sebelum terkirim ada popup konfirmasi. Setelah dikirim, evidence tidak bisa diubah, diganti,
  atau dihapus.
- [x] KPI yang dihitung: KPI aktif yang memang diisi di kuartal itu. KPI tahunan (Yearly) hanya Q4,
  KPI Semesteran dihitung di semua kuartal. KPI Wajib dan KPI yang targetnya belum disetujui tidak
  dihitung.
- [x] Evidence yang dikembalikan atasan: karyawan ganti, Simpan, lalu Kirim lagi. KPI lain tidak perlu
  diulang. Yang pernah dikembalikan hanya bisa diganti, tidak bisa dihapus.
- [x] Migration `2026_12_07_000000_add_draft_to_status_penilaian` sudah dijalankan di `db_pak`; 7 data
  lama tidak berubah. **Wajib dijalankan juga saat deploy** (`php artisan migrate`), kalau tidak
  Simpan akan error. Backup sebelum migrasi:
  `C:\Users\User-AP\Downloads\PAK_backup_capaian_sebelum_draft_20261207.sql`.
- [x] Tes otomatis: 86 lulus, 3 gagal (sudah gagal sebelumnya).
- [x] Dua temuan review diperbaiki: server menolak isian `bulan` pada KPI non-bulanan (celah
  menembus kunci setelah kirim), dan KPI tahunan hanya bisa diisi di Q4 (form otomatis memilih Q4).
- [x] Dicek di browser pada salinan database: 7 draft tersimpan, atasan belum melihat apa pun, tombol
  Kirim muncul setelah 7 dari 7, popup tampil, lalu atasan melihat kiriman. Tanpa error JavaScript.
- Pembagian kerja: rencana dan review oleh Sonnet; coding dan testing oleh Gemini 4 Carbon (Medium)
  lewat Antigravity CLI; cek browser dan migrasi database oleh sesi utama Claude.

**Belum**
- [x] Sudah di-commit (`f558bdb`).
- [ ] Menjalankan tes e2e. Langkahnya sudah disesuaikan, tetapi tombol Kirim tidak akan muncul kalau
  akun uji masih punya KPI aktif lain tanpa evidence.
- [ ] Rekam ulang video panduan karyawan (01), masih menampilkan alur lama. Teks di halaman Panduan
  juga belum menyebut Simpan lalu Kirim.
- [x] Data lama: evidence Q2 yang macet pada KPI tahunan milik Roys Dwinugroho sudah dihapus bersama
  6 evidence uji lainnya (reset untuk uji ulang, target KPI tetap). Backup tabel dan file:
  folder `PAK_backup_evidence_roys_20261207` di Downloads.
- [ ] KPI Monthly: kuartal dianggap lengkap walau baru 1 bulan terisi, dan bulan lain masih bisa
  ditambah setelah dikirim (mengubah rata-rata). Halaman Menilai juga hanya menampilkan 1 bulan per
  kuartal (sudah begitu sebelumnya). Perlu keputusan.

**Kendala / catatan**
- Evidence yang dikembalikan lalu disimpan ulang hilang dari tampilan atasan dan skor sampai dikirim
  lagi.
- Tombol Upload Evidence tetap bisa dibuka untuk kuartal yang sudah terkirim; penolakan baru muncul
  saat Simpan.
- File evidence (termasuk draft) bisa dibuka siapa pun yang tahu alamat filenya (sudah begitu
  sebelumnya).
- Akun admin masih bisa menghapus KPI miliknya sendiri beserta evidence yang sudah terkirim (sudah
  begitu sebelumnya).

### Revisi Soft Comp: 5 wajib + 3 pilihan sendiri

- 1 penilai menilai maksimal 8 orang: 5 wajib (atasan: anggota timnya dulu, sisanya rekan satu unit) dan 3 dipilih sendiri dari departemen lain dalam satu direktorat.
- Satu orang maksimal dipilih oleh 3 penilai. Calon tampil 6 acak, ada tombol "Acak Lagi", pilihan tidak bisa diubah.
- Berlaku mulai periode 2026. Penugasan 2026 di data asli sudah dibuat ulang (234 baris); penilaian 2026 lama (10, 4 final) dihapus. Backup: `PAK_backup_softcomp_sebelum_generate_20261207.sql` di Downloads.
- Tes: 98 lulus, 3 gagal (sudah gagal sebelum revisi ini). Uji tampilan di Chrome lulus.
- Perlu ditindaklanjuti SDM: 201 dari 234 karyawan standar nilainya 1 (nilai otomatis A); 13 penilai mendapat kurang dari 5 tugas wajib; sebagian orang (terutama Direktorat Utama) bisa kehabisan calon untuk 3 pilihan.

### Cek ulang data atasan & istilah "bawahan"

- Acuan: `PAK_Karyawan_Atasan_2026.xlsx` (30 November). 228 pasangan atasan di sistem sama persis dengan file, tidak ada yang diubah.
- 5 orang tanpa atasan di file maupun sistem, perlu konfirmasi: Edi Wibowo, Daniar Rosyanti, Suhendro, Wasit Aulawi, Yayang Aritonang.
- Role: kolom Akses di file lama masih `user` untuk 30 orang yang sekarang `atasan` (termasuk AVP). Ditambah 2 Area Manager (Dwi Surahman Rangkuti, Mochamad Taufiqur Rochman). Salinan terbaru: `PAK_Karyawan_Atasan_2026_terbaru.xlsx`.
- Kata "bawahan" di halaman Soft Comp diganti "anggota tim" / "rekan kerja".

### Revisi halaman atasan & kalimat keadaan kosong

- Tab "Progress Rekan" di halaman Menilai KPI Karyawan dihapus, beserta route `atasan.kpi.rekap`.
- Kalimat kosong di halaman atasan, kartu dashboard atasan, dan halaman KPI karyawan diperbarui; label "Menunggu Approval" menjadi "Menunggu Persetujuan", termasuk di halaman admin dan lonceng notifikasi.
- Tes: 98 lulus, 3 gagal (sudah gagal sebelumnya). Tes e2e belum dijalankan.

### Revisi Soft Comp: pilihan harus beda departemen

- 3 pilihan: 1 orang per departemen (tetap satu direktorat). Boleh dobel hanya kalau departemen lain sudah tidak punya calon, mis. direktorat SPI/Direktorat Utama yang cuma punya 2 departemen lain.
- Label kartu bawah jadi "N dipilih · M selesai dinilai" supaya jumlah pilihan tidak tertukar dengan jumlah yang sudah dinilai.
- Laporan "baru pilih 2 tapi 3/3": log server mencatat 3 kali Pilih dari akun TP03195; penyebab di kode tidak ditemukan. Pantau kalau terulang.
- Tes: 99 lulus, 3 gagal (sudah gagal sebelumnya). Tampilan setelah revisi ini belum dicek di browser.
- 3 pilihan percobaan dari akun TP03195 (beserta 1 jawaban penilaian) di-reset supaya bisa dicoba ulang. Backup: `PAK_backup_softcomp_sebelum_reset_pilihan_20261207.sql` di Downloads.

### Riwayat di halaman Menilai KPI Karyawan

- Tab **Riwayat** ditambahkan, sama seperti di halaman Approve: dikelompokkan per karyawan, filter karyawan dan status. Berisi capaian anggota tim langsung yang sudah diproses (menunggu Atasan 2, menunggu admin, disetujui, dikembalikan), dengan kuartal, nilai, dan catatan pengembalian.
- Tes: 100 lulus, 3 gagal (sudah gagal sebelumnya). Dicek di Chrome pada salinan database, tanpa error JavaScript.
- Data asli belum punya capaian (setelah reset Roys), jadi Riwayat di sana masih kosong sampai ada yang dinilai.

### Istilah "Reviewer" diganti

- Istilah "Reviewer 1/2" di halaman atasan diganti "Atasan 1/2"; judul bagian menjadi "Perlu Tindakan Anda" dan "Persetujuan Lanjutan".
- Tes: 100 lulus, 3 gagal (sudah gagal sebelumnya). Langkah tes e2e disesuaikan, belum dijalankan; tampilannya belum dicek di browser.

### Sub KPI a/b/c satu kartu & posisi tombol

- Halaman KPI karyawan: sub-KPI tampil menjorok di bawah judul induknya dalam satu kartu. Tiap sub tetap punya tombol Lihat/Upload, bobot, dan status sendiri.
- Tombol Lihat dan Upload Evidence tetap di kanan atas walau nama KPI panjang (di layar HP turun ke bawah).
- Kolom baru `kpi_individu.induk` (migration `2026_12_07_000001_add_induk_to_kpi_individu`, **wajib `php artisan migrate` saat deploy**). Diisi dari Excel untuk 470 dari 482 sub-KPI; 12 sisanya tampil dengan judul "Sub KPI". Importer ikut menyimpan judul induk. Backup: `PAK_backup_kpi_sebelum_induk_20261207.sql` di Downloads.
- Judul induk yang tercatat sebagai KPI berbobot 0 tidak lagi diminta evidence saat Kirim.
- Tes: 101 lulus, 3 gagal (sudah gagal sebelumnya). Dicek di Chrome.
- Halaman atasan (usulan, persetujuan Atasan 2, penilaian) dan admin (persetujuan usulan, rincian karyawan) memakai pengelompokan yang sama (`pakKelompokSubKpi` di `public/js/error-helper.js`). Dicek di Chrome pada salinan database, tanpa error JavaScript. Daftar riwayat dan antrean penilaian capaian tetap per baris.
- Belum: Sejumlah sub-KPI berbobot 0 di data (perlu dicek SDM).

### Isian sub KPI di form (karyawan & admin)

- Form "Tambah KPI" punya tombol opsional "+ Tambah sub KPI": menambah a, b, c (maksimal h), masing-masing dengan nama, target, dan bobot. Isian lain (tipe, definisi, formulasi, kriteria skor, dll.) cukup sekali dan berlaku untuk semua sub.
- Tiap sub tersimpan sebagai satu KPI dengan `induk` = nama KPI, tampil dalam satu kartu. Total bobot tetap dibatasi 100%.
- Karyawan: sub yang diajukan menunggu persetujuan atasan. Admin: langsung aktif.
- Batasan: sub hanya bisa dibuat saat menambah KPI baru; edit dilakukan per sub, dan sub belum bisa ditambahkan ke KPI yang sudah ada.
- Kode: field `sub_kpi` dan `buatKpi()` di `SimpanKpiIndividuRequest` (dipakai kedua controller); tampilan dan skrip di `resources/views/kpi/_form-kpi.blade.php`.
- Perbaikan bug lama di admin: popup Rincian KPI tertutup sendiri setelah menyimpan atau menghapus KPI.
- Tes: 103 lulus, 3 gagal (sudah gagal sebelumnya). Simpan dicek di Chrome (karyawan & admin) pada salinan database; hapus KPI di admin belum diklik di browser.

### Evidence terkirim hanya bisa dilihat & tombol Kirim di bawah

- Kuartal yang sudah dikirim ke atasan tidak bisa dipilih lagi di popup Upload Evidence. Kalau semua kuartal KPI itu sudah dikirim (KPI tahunan: setelah Q4), kartunya tinggal tombol "Lihat". Kalau atasan mengembalikan, tombol Upload muncul lagi untuk kuartal itu.
- Panel "Kirim ke Atasan" dan pesan hasil kirim dipindah ke paling bawah tab Target Kinerja.
- Penolakan upload/hapus di server sudah ada sebelumnya; yang diubah tampilan dan data `kuartal_terkirim` di `KpiIndividuController::data()`.
- Dikerjakan Gemini (Antigravity), di-review dan dirapikan Claude. Tes: 104 lulus, 3 gagal (sudah gagal sebelumnya). Dicek di Chrome pada salinan database; "dikembalikan atasan" disimulasikan lewat database.

### KPI Wajib tidak dinilai atasan

- KPI Wajib dibuat otomatis, jadi tidak lagi tampil di rincian penilaian atasan maupun tab Riwayat persetujuan target (scope `bukanWajib()` di model `KpiIndividu`). Di data 2026 semuanya sudah berstatus aktif, tanpa capaian, dan berbobot 0, sehingga skor tidak berubah.
- Tes: 105 lulus, 3 gagal (sudah gagal sebelumnya). Belum dicek di browser.

### Tombol Revisi untuk karyawan

- Usulan KPI diminta revisi: tombol Edit dan Upload Evidence diganti "Revisi". Form terisi data usulan sebelumnya beserta catatan atasan; "Kirim Revisi" langsung mengirim ulang ke atasan.
- Evidence dikembalikan: tombol Upload Evidence diganti "Revisi". Popup terisi persentase, penjelasan, catatan atasan, dan file lama (tetap dipakai kalau tidak upload yang baru). Setelah disimpan jadi draft, lalu dikirim lewat tombol Kirim di bawah.
- Server: dokumen tidak wajib diunggah ulang bila draft/evidence yang dikembalikan sudah punya file (`UploadCapaianKuartalRequest`).
- Tes: 106 lulus, 3 gagal (sudah gagal sebelumnya). Dicek di Chrome pada salinan database; status "diminta revisi/dikembalikan" disiapkan lewat database.

### Jumlah KPI dihitung per KPI utama

- Sub a, b, c di bawah satu induk kini dihitung 1 KPI pada: ringkasan "Sudah di-approve X dari Y KPI", "(X dari Y KPI sudah ada evidence)", angka tombol Approve atasan, dan jumlah KPI pada persetujuan Atasan 2 serta admin (`KpiIndividu::jumlahKpiUtama()`).
- Tidak berubah: bobot, capaian, skor, serta hitungan evidence/penilaian (tetap per sub).
- Di data 2026: 2.279 baris KPI = 1.988 KPI utama; hitungan server sama dengan pengelompokan di layar untuk 133 karyawan.
- Tes: 107 lulus, 3 gagal (sudah gagal sebelumnya). Ringkasan karyawan dicek di Chrome; angka di halaman atasan dan admin belum dilihat di browser.

### Halaman atasan: klaim rentang & tulisan "Rata-rata" dihapus

- Rentang klaim (0–25%, 26–50%, dst.) dan peringatan "selisih dengan klaim" dihapus dari halaman atasan dan admin. Persentase yang diisi karyawan tetap tampil. Kolom `klaim_skor` tetap disimpan.
- Tulisan "Rata-rata: x%" dihapus dari penilaian Atasan 1 dan persetujuan Atasan 2.
- Rumus **tidak diubah** (diputuskan): capaian setahun = Q1–Q4 dibagi 4, kuartal kosong dihitung 0 (KPI tahunan hanya Q4). Karyawan dan admin masih melihat "Rata-rata" tersebut.
- Tes: 107 lulus, 3 gagal (sudah gagal sebelumnya). Penilaian Atasan 1 dan admin dicek di Chrome; layar Atasan 2 menyusul dicek (database tiruan).

### Perbaikan: Riwayat kosong untuk Atasan 2

- Sebelumnya tab Riwayat (penilaian dan persetujuan target) hanya mengambil anggota tim langsung, sehingga keputusan sebagai Atasan 2 tidak muncul. Sekarang semua item yang pernah diputuskan sendiri ikut tampil (dari `kpi_riwayat_approval`).
- Tes di `KpiApprovalRaceTest` lulus (total 108 lulus, 3 gagal lama). Dicek di Chrome pada database tiruan (Atasan 2 TP03195): layar Persetujuan Lanjutan tanpa klaim/rata-rata, tab Riwayat menampilkan 6 capaian TP19417, tanpa error JS. Riwayat persetujuan target juga dicek (catatan uji di database tiruan): keputusan sebagai Atasan 2 tampil.

### Soft Comp: 2 pilihan lintas departemen, wajib beda departemen

- Koreksi aturan (menggantikan "maks 2 per departemen"): pilihan lintas departemen sekarang **2 orang, masing-masing dari departemen berbeda** dalam satu direktorat. Contoh: orang SDM yang sudah memilih 1 dari Rantai Pasok, pilihan berikutnya wajib dari departemen lain. Unit pimpinan (mis. "Direktorat Keuangan") tetap dihitung sebagai departemen. Kalau departemen lain sudah tidak punya calon, tetap boleh dari departemen yang sama supaya tidak macet.
- Pilihan lintas departemen TP19417 (1) dan TP03195 (3, sisa aturan lama) direset di `db_pak` atas permintaan; belum ada penilaian yang terisi untuk pilihan itu. Pilihan orang lain tidak diubah. Backup di Downloads (`backup_db_pak_sebelum_reset_pilihan_*.sql`).
- Tes di `PilihanPenilaiSoftCompTest` disesuaikan dan lulus (total 108 lulus, 3 gagal lama). Dicek di Chrome pada database tiruan (TP19417, sudah punya 1 pilihan Rantai Pasok): Rantai Pasok tidak muncul dalam 20 kali acak, pemaksaan pilih Rantai Pasok ditolak (422), setelah pilihan ke-2 daftar calon hilang, tanpa error JS.

### Data: bobot KPI yang belum masuk (cek ulang Excel)

- Laporan atasan: ada karyawan yang bobot KPI-nya belum masuk. Dicek 21 file Excel KPI di folder Downloads terhadap `db_pak` (KPI Wajib tidak dihitung). Tidak ada perubahan kode.
- Dibetulkan di `db_pak` (periode 2026), sesuai file Dept. SDM & Tata Kelola: TP03195 (4 KPI bobot 0 → 15, 6, 8, 6) dan TP13253 (2 KPI bobot 0 → 15, 6). Keduanya sekarang total 100. Backup sebelum diubah ada di folder Downloads (`backup_db_pak_sebelum_betulin_bobot_20261207_143913.sql`).
- Menunggu konfirmasi: file Dept. SDM berlabel DRAFT; TP19418 (ada formulir versi VP dan AVP); TP19454 (dua versi, 99 dan 100); formulir Bagian Hukum untuk TP13253 beda rincian dengan file Dept. SDM.
- Belum diubah karena formulir Excel-nya sendiri belum 100: TP14264, TP19444, TP18373, TP16328, TP11226, TP15310, TP14265, TP19403. TP11226: 3 KPI strategis di formulirnya tidak diberi bobot.
- Ada 11 karyawan dengan total di atas 100 (101 s.d. 149,66), belum diubah. 102 karyawan belum punya KPI; formulirnya tidak ditemukan di file yang dicek.

### Data: menyamakan isi KPI di sistem dengan Excel (tahap 1)

- Dibandingkan semua kolom formulir Excel dengan `kpi_individu` 2026 (132 karyawan). Sebelum perbaikan hanya 17 yang persis sama: definisi tidak tersimpan, formulasi/kriteria masuk kolom yang salah, satuan/data konsolidasi/data producer banyak kosong.
- Tahap 1 sudah diterapkan ke `db_pak` (1.799 baris KPI): definisi, formulasi, kriteria, satuan, data konsolidasi, data producer, definisi KPI Wajib, rentang skor 4–1, dan 3 polaritas Minimize. Nama, bobot, target, frekuensi, status, dan capaian tidak berubah (diverifikasi dengan checksum). Backup: Downloads `backup_db_pak_sebelum_samakan_excel_20261207_144649.sql`.
- Sesudahnya 68 karyawan persis sama, kolom teks cocok semua kecuali 2 sel satuan TP19418 (di Excel berisi rumus panjang).
- Tahap 2, menunggu keputusan atasan (rincian di Downloads `sisa_selisih_setelah_tahap1_20261207.csv`): "Bulanan" disimpan sebagai Quarterly (keputusan saat impor, dihitung cocok) dan "Harian" tidak ada pilihannya; 84 periode dan 34 target beda; 8 nama beda; 1 bobot beda (TP18369 d. Produk Bio, Excel 2 vs sistem 3); 77 baris Excel tidak ada di sistem (40 di antaranya blok "Pengadaan" di 5 formulir Daan & Inbound yang dulu sengaja dilewati). TP16336 formulirnya tidak ditemukan.
- Belum dibandingkan: pengelompokan bagian dan induk/sub KPI.
- Bug importer yang belum diperbaiki: bobot berupa rumus Excel (mis. `=5*3/100`) terbaca 0 (`bacaBobotPersen`).

### Perbaikan: KPI Wajib tidak ikut dihitung di jumlah KPI

- Masalah: halaman KPI TP03195 menulis "dari 20 KPI" padahal daftarnya 13 (7 sisanya KPI Wajib). Dikerjakan Gemini (kode & tes), ditinjau dan diuji di sini.
- `KpiIndividu::jumlahKpiUtama()` sekarang melewati KPI Wajib; ringkasan di halaman karyawan ikut. Rekap laporan admin ("x/y dinilai") juga dihitung per KPI utama tanpa KPI Wajib dan baris judul (sebelumnya karyawan tidak mungkin berstatus "Sudah"). Header Riwayat persetujuan target dihitung per KPI utama.
- Dicek: 134 karyawan, hitungan daftar = server = rekap (0 beda); di Chrome TP03195 13/13, TP19417 8/8, TP12242 7/7, rekap admin 0/13, tanpa error JS.
- Tes: 110 lulus, 4 gagal. 3 gagal lama; 1 baru (`draft tidak terlihat oleh skor maupun atasan`) berasal dari perubahan lain yang dibuat bersamaan (draft capaian ikut dimuat di `KpiScoreCalculator::hitungTotalKaryawan`), **belum diputuskan**.

### Status akhir hari ini

- Sudah di-commit: sampai `f39042c` (termasuk revisi target & realisasi, lihat bagian 8 Desember di bawah).
- Testing dilakukan lewat tunnel sementara ke data asli (debug dimatikan).
- Data asli `db_pak` sudah diubah hari ini (bobot 6 KPI dan penyamaan isi KPI tahap 1). Perubahan data tidak ikut commit; server lain harus disamakan terpisah.
- Menunggu keputusan: konfirmasi bobot KPI dan tahap 2 penyamaan Excel (lihat bagian Data di atas); atasan untuk 5 orang tanpa atasan; atasan 2 staf SPI (file 30 November: Sigit Pribadi, `crosscheck-atasan.xlsx`: Widodo Heru Sulistyo).

## Revisi: capaian otomatis dari target & realisasi (8 Desember 2026)

Sudah di-commit: `78c8a39` dan `f39042c`.

### Form Upload Capaian

- Karyawan mengisi **Target kuartal ini** dan **Realisasi kuartal ini**; persentase muncul otomatis. Dokumen tetap wajib sebagai bukti pendukung.
- Target dari data KPI adalah **target setahun**: hanya ditampilkan sebagai keterangan, karyawan sendiri yang memecahnya per kuartal.
- **Satuan** berupa pilihan (%, Dokumen, Laporan, Kali, Kejadian, LHA, Poin, Hari, Jam, Bulan, Rupiah, Orang, Unit, Ton) dan "Lainnya (ketik sendiri)". Pilihan awal mengikuti data KPI. Terkunci setelah ada kuartal yang dikirim.
- Satuan Rupiah diberi titik ribuan otomatis (koma untuk desimal).
- Halaman atasan dan admin menampilkan target dan realisasi per kuartal.

### Cara hitung

- **Bar tiap kuartal** = realisasi ÷ target kuartal itu.
- **Nilai KPI** = total realisasi ÷ total target dari kuartal yang sudah diisi.

| Kuartal | Target / realisasi | Bar | Nilai KPI |
|---|---|---|---|
| Q1 | 80 / 85 ton | 106,25% | 106,25% |
| Q2 | 50 / 20 ton | 40% | 80,77% |
| Q3 | 40 / 40 ton | 100% | 85,29% |

- Boleh **lebih dari 100%** (mis. 100 dari 50 = 200%); batas teknis 999,99%. Panjang bar tetap berhenti di penuh.
- Warna bar: merah < 40%, kuning < 80%, hijau 80% ke atas.
- "Makin kecil makin baik" (Minimize): maksimal 100%; kalau realisasi melebihi target = target ÷ realisasi.
- Target 0: untuk Minimize atau target "Nihil"/"Nol"/"Zero", realisasi 0 = 100% dan selain itu 0%. Untuk yang lain, "tidak ada target" (realisasi di atas 0 = 100%).
- KPI dengan Data Konsolidasi "Rata-Rata": tetap rata-rata kuartal.
- Capaian lama yang hanya berupa persentase dan KPI bulanan: tidak berubah.
- Rumus uji coba khusus akun Roys sudah dihapus.

### Pengerjaan & verifikasi

- Kode ditulis lewat `agy` (Gemini untuk server, Claude untuk tampilan), ditinjau dan dibetulkan manual; tes ditulis manual.
- Tes otomatis: 116 lulus, 4 gagal. 3 gagal lama; 1 (`draft tidak terlihat oleh skor maupun atasan`) karena perubahan lain yang membuat draft ikut dihitung.
- Chrome pada salinan data: isian karyawan, rumus lengkap, dan tampilan atasan benar, tanpa error. **Halaman admin belum dicek di browser.**

### Video demo untuk atasan

- `demo-kpi-target-realisasi-ton.mp4` (±1 menit) dan gambar hasil akhirnya `demo-kpi-target-realisasi-ton.png`, di folder Downloads (tidak ikut repo).
- Data simulasi pada salinan database: KPI "Volume Produksi (CONTOH)", akun Roys. Data asli tidak berubah.
- Skenario: Q1 80/100 = 125%, Q2 50/20 = 40%, Q3 40/60 = 150%, Q4 60/15 = 25%; nilai KPI akhir 195/230 = 84,78% (hijau). Kelebihan Q1 dan Q3 menutupi kekurangan Q2 dan Q4, bahan untuk pertanyaan nomor 1 di bawah.

### Data & deploy

- Wajib `php artisan migrate`: `satuan_realisasi` (kpi_individu), `target_angka` dan `realisasi` (kpi_capaian_kuartal).
- Di `db_pak` sudah dijalankan, data lama tidak berubah. Backup terakhir di Downloads: `backup_db_pak_sebelum_target_per_kuartal_20261208_094728.sql`.
- Server yang sempat menjalankan migrasi versi pertama (target setahun) harus `php artisan migrate:rollback --step=1` dulu **sebelum** mengambil kode baru, lalu `migrate` lagi.

### Perlu dikonfirmasi ke atasan

1. Persentase di atas 100% perlu batas atas (mis. 120%)? Sekarang satu KPI bisa menutupi KPI lain yang kurang. Nilai PAK akhir tetap dibatasi skala maksimalnya.
2. KPI "makin kecil makin baik" juga boleh lebih dari 100%?
3. Kuartal yang belum diisi tidak ikut dihitung (dulu dihitung 0). Di akhir tahun, perlu mengurangi nilai?
4. Target per kuartal diisi karyawan sendiri; atasan harus mengecek angka targetnya, bukan hanya realisasi.
5. Evidence yang masih draft sekarang ikut masuk skor. Memang diinginkan?

## Revisi Soft Comp: 3 pilihan, maksimal 2 per departemen (8 Desember 2026)

Status: sudah dikoding dan di-commit (`0bb1e37`). Menggantikan aturan "2 pilihan beda departemen" (7 Desember), yang ternyata salah tangkap.

### Aturan

- **5 wajib** dari departemen sendiri (tidak berubah) + **3 pilihan** dari departemen lain dalam direktorat yang sama.
- **Maksimal 2 orang dari departemen yang sama.** Boleh 2 + 1 atau 1 + 1 + 1; 3 dari satu departemen ditolak.
- Kalau di direktorat itu sudah tidak ada calon dari departemen lain, sisanya boleh dari departemen yang sama, supaya jatah tetap bisa dipenuhi.
- Unit pimpinan ("Direktorat Keuangan", "Direktorat Operasi") dihitung sebagai departemen tersendiri.
- Pilihan yang sudah ada tetap dipakai (mis. Roys sudah 2, tinggal 1).

### Pengerjaan & verifikasi

- Logika (`PilihanPenilaiSoftComp`) ditulis lewat `agy` (Claude); teks petunjuk di halaman dan tes dikerjakan manual.
- Tes otomatis: 117 lulus, 4 gagal (kegagalan yang sama dengan sebelumnya).
- Chrome pada salinan data, tanpa error: Roys (Dir. Keuangan) 2 Rantai Pasok diterima, ke-3 dari Rantai Pasok ditolak, 1 Adm. Keuangan diterima; karyawan Produksi (Dir. Operasi) 3 unit berbeda diterima.
- Tidak ada perubahan database; tidak perlu migrasi.

## Tindak lanjut target & realisasi (8 Desember 2026)

- Contoh ton (bar per kuartal, nilai KPI gabungan, boleh lebih dari 100%) **sudah disetujui atasan**.
- Rumusnya sama untuk semua satuan; satuan hanya label di belakang angka.
- Diperbaiki: target berbunyi "Zero ..." (mis. Zero Temuan Major) berpolaritas Maximize sebelumnya dinilai 100% walau ada temuan. Sekarang 0%. Belum ada isian yang terdampak. Tes: 117 lulus, 4 gagal lama. Sudah di-commit (`0bb1e37`).

### KPI tenggat waktu diubah ke Minimize (data)

- Masalah: KPI tenggat waktu tertulis Maximize, jadi telat malah dinilai tinggi (target 3 hari, realisasi 6 hari = 200%; seharusnya 50%).
- Diubah di `db_pak`: polaritas 12 isian bersatuan Waktu / H+3 menjadi **Minimize** (id 3, 4, 7, 43, 45, 64, 77, 78, 89, 90, 93, 3199). Belum ada capaian yang terisi di KPI tersebut.
- Tidak diubah: Laporan Rencana Audit Tahunan (RAT), karena targetnya 100% (persentase). Satuan awalnya masih tampil "Hari", jadi pemiliknya perlu menggantinya ke "%" saat mengisi.
- Karyawan harus mengisi **jumlah hari** untuk 12 isian ini; kalau diisi persen, angka yang lebih kecil justru dinilai 100%.
- Target berupa tanggal (30 Juni, 31 Maret): jangan isi angka tanggalnya saja (selesai 5 Juli akan terbaca 5 < 30 = tepat waktu). Isi jumlah hari dari awal periode, mis. 30 Juni = 181, 5 Juli = 186. **Perlu disampaikan ke pemilik KPI**; form belum mengingatkannya.
- Backup di Downloads: `backup_db_pak_sebelum_polaritas_tenggat_20261208_100915.sql`.
- Perubahan data tidak ikut commit; server lain harus disamakan, dan impor ulang Excel bisa mengembalikannya ke Maximize kalau file Excel-nya tidak ikut dibetulkan.

## Evidence: hapus per file & tambah dokumen saat upload ulang (8 Desember 2026)

Status: sudah dikoding, diuji, dan di-commit (`4cef67b`).

### Perubahan

- Sebelumnya upload ulang mengganti **semua** dokumen lama. Sekarang file baru **ditambahkan**, dan file lama dihapus satu per satu.
- Berlaku untuk isian draft dan yang dikembalikan atasan. Penghapusan baru terjadi saat **Simpan**.
- Setiap kuartal harus punya minimal 1 dan maksimal 10 dokumen.
- Tampilan daftar "Dokumen tersimpan": satu baris per file (jenis file, "Dokumen N", Lihat, Hapus). Yang ditandai hapus berlatar merah muda dengan tulisan "Akan dihapus saat disimpan" dan tombol Batal.

### Pengerjaan & verifikasi

- Fitur ditulis manual (`agy` gagal: kuota Gemini habis, Claude di `agy` berhenti). Perbaikan tampilan ditulis lewat `agy` (Claude).
- File berubah: `UploadCapaianKuartalRequest`, `KpiIndividuController::uploadCapaian`, `kpi/index.blade.php`, `KpiUploadCapaianTest`.
- Tes otomatis: 118 lulus, 4 gagal (kegagalan lama).
- Chrome pada salinan data: hapus 1 sambil tambah 1, ganti semua file, hapus semua tanpa file baru (ditolak), catatan atasan tampil saat dikembalikan, tombol Batal.
- Tidak ada migrasi. Di server lain jalankan `npm run build` (ada class tampilan baru).

### Insiden: 2 file evidence asli tertimpa saat pengujian

- Server uji memakai salinan database tetapi masih menulis ke folder file asli.
- Terdampak: KPI **Keterisian Manning Power** (Roys), evidence **Q1 dan Q2** (draft). `2026_TP19417_2202_Q1_1.pdf` dan `..._Q2_1.pdf` sekarang berisi PDF uji kosong; aslinya tidak ada cadangannya.
- **Belum diperbaiki:** upload ulang kedua dokumen itu lewat form.
- Sisa 3 file uji yang tidak dipakai data mana pun (`2026_TP19417_2199_Q1_1.pdf`, `2199_Q2_1`, `2202_Q4_1`) belum dihapus. `2202_Q3_1` **jangan dihapus**: sejak 11:32 sudah berisi dokumen asli (upload Q3 di aplikasi).
- Pencegahan: server uji wajib memakai folder penyimpanan sendiri, dan server uji lama dimatikan dulu.

### Perlu dikonfirmasi ke atasan

- Kriteria KPI Keterisian Manning Power membatasi pencapaian di **110%**, sedangkan sistem belum menerapkan batas itu (terkait pertanyaan batas atas di atas).

## Total akumulasi per KPI & satuan persen dihapus (8 Desember 2026)

Status: sudah dikoding dan diuji, **belum di-commit**.

### Total akumulasi

- Tampil di bawah bar tiap KPI, selalu dalam persen, di halaman karyawan, Atasan 1 (Menilai KPI Karyawan), Atasan 2 (Persetujuan Lanjutan), dan Admin (Persetujuan Capaian & rincian karyawan).
- Atasan hanya menghitung kuartal yang sudah dikirim, jadi angkanya bisa berbeda dengan halaman karyawan yang ikut menghitung draft.
- Hanya informasi: nilai KPI dan bar per kuartal tidak berubah.
- Pembaginya tergantung target setahun di KPI:

| Target setahun di KPI | Dibagi dengan | Contoh |
|---|---|---|
| Jumlah (mis. "10 Dokumen", "Rp. 10,20 Miliar") | target setahun itu | 4 ÷ 10 = 40% |
| Persen atau kalimat (mis. "70%", "Zero Accident") | total target kuartal yang sudah diisi | 3 ÷ 5 = 60% |

- KPI dengan konsolidasi rata-rata dirata-rata, bukan dijumlah. KPI Minimize: di bawah atau sama dengan target = 100%.
- Isian lama tanpa target kuartal: hanya tampil total realisasinya.

### Satuan persen dihapus

- Pilihan "%" dihilangkan dari form. KPI yang belum punya satuan menampilkan "Pilih satuan".
- Server menolak satuan yang mengandung "%", kecuali KPI yang satuannya sudah terkunci "%" oleh kuartal terkirim.
- Satuan berlaku untuk semua kuartal satu KPI: kuartal draft yang dulu diisi dalam % perlu diisi ulang setelah satuannya diganti.

### Label status Atasan 1

- Di Menilai KPI Karyawan, "Menunggu Atasan 1" menjadi **"Menunggu Penilaian Anda"**. Daftar riwayat tetap "Menunggu Atasan 1" karena juga dilihat peran lain.

### Pengerjaan & verifikasi

- Fungsi total akumulasi ditulis Claude di `agy`; pemasangan, satuan, validasi, dan tes dikerjakan manual.
- File: `public/js/error-helper.js` (`pakTotalAkumulasi`, dipakai semua halaman), `KpiIndividu::dataAkumulasi`, `KpiScoreCalculator`, `PenilaianCapaianController`, `Admin/PenilaianCapaianApprovalController`, `UploadCapaianKuartalRequest`, view `kpi`, `atasan/kpi`, `laporan/kpi-individu`, `RealisasiCapaianTest`.
- Tes otomatis: 119 lulus, 4 gagal (kegagalan lama).
- Chrome pada salinan data, tanpa error: simpan tanpa satuan ditolak; Q1 100%, Q2 60%; angka 60% sama di halaman Atasan 1, Atasan 2, dan Admin.
- Tidak ada migrasi. Di server lain jalankan `npm run build`.

### Belum / perlu dikonfirmasi

- Dengan pembagi total target kuartal, kuartal yang belum diisi tidak terhitung. Kalau harus terhadap setahun penuh, form perlu isian "Target setahun" dalam satuan yang sama.

### Video demo untuk atasan

- `Downloads\demo-kpi-total-akumulasi-v2.mp4` (±2,5 menit, salinan data): pilih satuan, Q1 100% lalu Q2 60%, ganti dokumen, kirim, lalu total yang sama (60%) di halaman Atasan 1, Atasan 2, dan Admin. Saat direkam tidak ada error. Nama dan NIK asli terlihat, jadi hanya untuk internal.

## Uji alur penuh (E2E) evidence (8 Desember 2026)

- Alur Q1 pada salinan data, 11 langkah lulus: upload, hapus/tambah dokumen, kirim, dikembalikan Atasan 1, upload ulang, dinilai Atasan 1, disetujui Atasan 2 dan Admin. Tidak ditemukan bug aplikasi.
- Dijalankan sebelum perubahan total akumulasi dan satuan di atas; skripnya memakai satuan % sehingga perlu disesuaikan kalau mau diulang.

## Migrasi: periode 2026 hanya Q4 & satuan ikut kuartal sebelumnya (8 Desember 2026)

Status: sudah dikoding, diuji, dan di-commit.

### Hanya Q4 untuk periode 2026

- Sistem baru dipakai mulai akhir tahun, jadi periode **2026 hanya Q4** yang aktif. Periode **2027 dan seterusnya** otomatis Q1–Q4 lagi begitu admin mengganti periode di Pengaturan.
- Q4 diisi dengan angka **setahun penuh (Januari–Desember)**. Form upload berlabel "Target setahun" dan "Realisasi setahun".
- Nilai 2026 dihitung dari Q4 saja; Q1–Q3 tidak dihitung 0.
- Q1–Q3 2026 hanya **disembunyikan**, tidak dihapus. Saat diubah, isinya 9 baris draft dan belum ada yang dikirim.
- Batas tahunnya di `config/app.php` (`tahun_hanya_q4`, bisa lewat env `PAK_TAHUN_HANYA_Q4`).

### Tulisan kuartal

- KPI Quarterly/Semesteran tertulis **Q4**, KPI Yearly tertulis **Tahunan** (menggantikan "Penilaian Tahunan"). Nilai yang disimpan tetap `Q4`.
- Pilihan "Periode Penilaian" di form usulan KPI ikut disesuaikan.

### Form upload: Satuan

- Kotak Satuan tidak lagi gepeng saat belum dipilih (sekarang "Pilih satuan"). Letaknya tetap di samping Target.
- Kalau kuartal lain pada KPI yang sama sudah punya realisasi (termasuk draft), satuan **terkunci** dengan keterangan "Mengikuti satuan kuartal sebelumnya"; server juga menolak satuan yang berbeda. Kalau hanya kuartal yang sedang diedit yang terisi, satuan masih bisa diganti.
- Baru terasa mulai periode 2027, karena 2026 hanya ada Q4.

### Pengerjaan & verifikasi

- Mode Q4: dikerjakan manual (`agy` gagal karena butuh izin terminal). Tulisan dan penguncian satuan: dikoding Gemini di `agy`, direview dan diuji Claude.
- File utama: `KpiCapaianKuartal` (scope `kuartal_aktif`), `KpiScoreCalculator::kuartalWajib` (sekarang butuh periode), `UploadCapaianKuartalRequest`, `public/js/error-helper.js` (`pakNamaKuartal`), view `kpi`, `kpi/_form-kpi`, `atasan/kpi`, `laporan/kpi-individu`.
- Perintah/halaman reset KPI tetap menghapus baris yang tersembunyi.
- Tes baru `HanyaQ4Test`; tes otomatis 121 lulus, 4 gagal (kegagalan lama). `phpunit.xml` mematikan mode Q4 supaya tes Q1–Q4 tetap jalan.
- Chrome pada salinan data, tanpa error: 2026 hanya Q4; label Q4/Tahunan benar; dengan Q1–Q4 dinyalakan, Q2 dan Q3 terkunci ke satuan Q1.
- Tidak ada migrasi. Di server lain jalankan `npm run build` dan `php artisan config:clear`.

### Belum

- Halaman Pengaturan masih menampilkan kuartal aktif **Q1** (hanya tulisan; bisa diganti ke Q4 di halaman itu).
- File evidence Q1/Q2 Roys yang tertimpa saat pengujian (lihat insiden di atas) kini tersembunyi karena periode 2026, tetapi isinya masih PDF uji.

## Impor KPI Departemen Komersial (Penjualan) & pindah atasan (9 Desember 2026)

Status: data sudah masuk database lokal `db_pak`; perbaikan importer sudah di-commit (cb80323).

Sumber: `Downloads\02 Penjualan All Wilayah - Formulir KPI Individu - Dep Komersial REV_!.xlsx`.

### Hasil impor

- **60 karyawan** periode 2026, masing-masing total bobot **100%** (termasuk 7 KPI Wajib berbobot 0). KPI Penjualan Rizki Andriyan menyusul, lihat di bawah.
- Total sistem sekarang 193 karyawan ber-KPI (sebelumnya 134).
- Dilewati: sheet matriks VAM dan dua template kosong ("PPD Luar Jawa", "Adm Penj Pelaksana"). Lingga Rizky N hanya muncul di VAM, tidak punya formulir sendiri.

### Perbaikan importer (`kpi:import-excel`, format `section`)

- Bobot dan target berupa rumus (mis. mengacu ke sheet VAM) sebelumnya terbaca 0; sekarang dibaca dari hasil yang tersimpan di Excel.
- Judul kelompok ("Nilai Penjualan Produk:", "Performa Penjualan", dsb.) sekarang menjadi induk sub-KPI a/b/c.
- "a Evaluasi …" (tanpa titik) tetap dianggap sub-KPI.
- Tes baru `ImportKpiExcelTest`. Tes otomatis: 122 lulus, 4 gagal (kegagalan lama).

### NIK yang diperbaiki berdasarkan nama (perlu dikonfirmasi ke pembuat Excel)

| Nama | Di Excel | Dipakai |
|---|---|---|
| Fensian Bhakti Adi | TP16335 (NIK milik M Shohib) | TP09216 |
| David Marida | TP9434 | TP19434 |
| Zulpan Iskandar | TP1234 | TP16334 |
| Mas Tanjung | kosong | TP26463 |
| Tiwit Yogi Wardani | TP 15294 (STAF PEMULA) | TP15294 |
| Adriani Kusumadanti | TP16333 (STAF PEMULA) | TP16333 |

Perintah impor yang dipakai (untuk diulang di server lain):

```
php artisan kpi:import-excel "<file>.xlsx" --skip-sheet="VAM VP PJ Wilayah 1 to All" --skip-sheet="VAM VP PJ Wilayah 2 to All" --skip-sheet="Pengembangan (PPD Luar Jawa)" --skip-sheet="Adm Penj Pelaksana" --nik-override="Mas Tanjung=TP26463" --nik-override="David M=TP19434" --nik-override="Zulpan Iskandar=TP16334" --nik-override="Tiwit=TP15294" --nik-override="Adriani=TP16333" --nik-override="Fensian (Pengembangan)=TP09216"
```

Tambahkan `--dry-run` untuk melihat dulu.

### Rizki Andriyan (TP18368)

- Sudah pindah departemen: 24 KPI lama (Pengadaan) **dihapus**, diganti 13 baris dari Excel Penjualan (6 KPI + 7 KPI Wajib). Belum ada capaian saat diganti.
- Perbandingan sebelum diganti: `Downloads\perbandingan-kpi-rizki-andriyan-20261209.xlsx`.

### Atasan & departemen karyawan yang pindah

Aturan: PPD → atasan 1 = **AM wilayahnya**, atasan 2 = **VP** (otomatis dari atasan si AM). Departemen diubah ke Komersial.

| Atasan 1 | Atasan 2 | Yang dipindah |
|---|---|---|
| Muammar As'adi | Purbo Sulistyo | 8 PPD (termasuk Rizki) |
| Bahrudin | Purbo Sulistyo | 5 PPD |
| Anas Afandi | Purbo Sulistyo | 5 PPD |
| Sulistyo Herlambang | Teten Andrianto | 2 PPD |
| Radiyani Mirza | Teten Andrianto | 1 PPD |
| Dwi Surahman Rangkuti | Teten Andrianto | Fensian (AAM Bengkulu) |

Perubahan atasan dan departemen dilakukan langsung di database (tabel `atasan_karyawan` periode 2026 dan `users.departemen_id`), jadi **harus diulang manual di server lain**.

### Backup (folder Downloads)

- `backup-db_pak-sebelum-impor-penjualan-20261209_074045.sql`
- `backup-db_pak-sebelum-ganti-kpi-rizki-20261209_080828.sql`
- `backup-db_pak-sebelum-ganti-atasan-rizki-20261209_081404.sql`
- `backup-db_pak-sebelum-ganti-atasan-ppd-20261209_081434.sql`
- `backup-db_pak-sebelum-ganti-atasan-fensian-20261209_081530.sql`

### Belum

- Jabatan 21 PPD dan Fensian di sistem masih jabatan lama.

### Data dummy dihapus (9 Desember 2026)

- Capaian dan file evidence uji coba milik Roys (17), Nurina (16), Ahmad Agung (1), dan Anno (1) sudah dihapus; `satuan_realisasi` KPI mereka dikosongkan lagi. Erfan dan Sigit memang tidak punya capaian. Definisi KPI tidak berubah.
- Setelah ini tidak ada capaian sama sekali di database lokal. Catatan lama soal evidence Q1/Q2 Roys dan file uji yang tersisa sudah tidak berlaku.
- Backup: `Downloads\backup-sebelum-hapus-dummy-20261209_081718` (database + 39 file).

### Pengecekan ulang impor Penjualan (9 Desember 2026)

- Setiap baris di 60 sheet karyawan dicocokkan dengan database, terpisah dari importer (nama, bobot, target): 1.202 baris Excel, **1.136 cocok persis**, 66 sisanya baris judul tanpa bobot. Tidak ada yang terlewat atau berlebih; semua total bobot 100%.
- Tercantum di matriks VAM tetapi **tidak punya formulir** di file, jadi belum punya KPI:

| Nama | NIK | Keterangan |
|---|---|---|
| Vendi Riyanto | TP26462 (di VAM: TK24303) | AAM Jawa Tengah I, pegawai terdaftar |
| Juli Rama L. | TP17346 | resign; memang tidak terdaftar sebagai pegawai |
| Lingga Rizky N | 2135598 | sudah keluar, digantikan Robby Ariesta Bram (2166527) |

- Vendi (pegawai baru) sudah terdaftar lengkap dengan atasannya; **formulir KPI-nya menyusul**.
- Robby sudah tercatat sebagai SVP Komersial dan atasan Purbo serta Teten, tetapi **belum punya KPI 2026**. Kolom Lingga di sheet VAM berisi 19 KPI (total 100%) yang bisa dipakai kalau disetujui.

### Pegawai resign (9 Desember 2026)

- Idham SP (TP07203) dan Fajar Setyabudi (TP10217) dinonaktifkan (users.aktif = 0), tidak dihapus. Keduanya masih tercatat sebagai penilai Soft Comp untuk 5 orang.
- Juli Rama tidak terdaftar di sistem. Nama Damayanti tidak ditemukan, perlu NIK atau nama lengkap.
- Backup sebelum dinonaktifkan: `Downloads/backup-db_pak-sebelum-nonaktifkan-resign-20261209_083134.sql`.
- Departemen pegawai tersimpan di dua tempat (users.departemen_id serta teks users.departemen/iddep). Saat pemindahan hanya yang pertama diubah, sehingga 18 orang masih tampil di departemen lama; sudah disamakan (backup: Downloads/backup-db_pak-sebelum-samakan-departemen-20261209_083917.sql). Di server lain, ubah ketiganya sekaligus.

## Impor Excel penilaian KPI Wajib & panduan penggunaan (9 Desember 2026)

Status: sudah dikoding dan diuji, **belum di-commit**.

### Cara pakai (admin)

Laporan KPI Individu → tab **Punishment/Reward** → blok "Penilaian KPI Wajib dari Excel":

1. **Unduh Template** sesuai periode terpilih (daftar karyawan ber-KPI sudah terisi).
2. Isi tiap indikator dengan **Ya** (target tercapai) atau **Tidak**. Kosong = belum dinilai.
3. Pilih file → **Pratinjau** (belum menyimpan apa pun) → **Terapkan**.

### Aturan hitung

| Jenis | Indikator | Ya | Tidak |
|---|---|---|---|
| Punishment | Zero Indisipliner, Zero Accident, Compliance Commitment | 0 | −poin |
| Reward | Learning Effectiveness, Corporate Innovation Contribution | +poin | 0 |
| Reward/Punishment | Performance Management Compliance, Risk Management Compliance | +poin | −poin |

- Poin bawaan **2** per indikator (bisa diubah di baris "Poin (%)" template, bilangan bulat 0–10); hasil bersih dibatasi **±10%**. **Angka ini usulan, belum dikonfirmasi atasan.**
- Hasil disimpan ke `kpi_punishment_reward` (satu per karyawan per periode, menimpa yang lama); rincian dicatat di Alasan. Hasil 0 menghapus data lama karyawan itu.
- Baris yang ketujuh indikatornya kosong tidak diubah. Kalau ada satu baris salah (NIK tidak dikenal/dobel, isian selain Ya/Tidak), tidak ada yang disimpan.
- Reward tidak bisa membuat total pencapaian melebihi total bobot (aturan lama).

### Pengerjaan & verifikasi

- Dikoding Gemini di `agy`, direview dan diuji Claude. Satu tes buatan Gemini salah cara membuat file ujinya, sudah diperbaiki.
- File: `Admin/KpiPunishmentRewardController` (`template`, `import`), `routes/web.php`, view `laporan/kpi-individu`, tes baru `ImportKpiWajibTest`. Tidak ada migrasi. Di server lain jalankan `npm run build`.
- Tes otomatis: 131 lulus, 4 gagal (kegagalan lama).
- Chrome pada salinan data, tanpa error: contoh 3 karyawan menghasilkan Reward 2%, Normal, dan Punishment 8%. Database asli belum diisi.

### Panduan penggunaan (folder Downloads)

- `Panduan-Penggunaan-KPI-PAK-2026.pptx` (30 slide: Karyawan, Atasan 1, Atasan 2, Admin, KPI Wajib).
- `prompt-ppt-panduan-kpi.txt` dan `screenshot-panduan-kpi/` (25 gambar) untuk membuat ulang.
- `template-kpi-wajib-2026.xlsx` dan `contoh-pengisian-kpi-wajib-2026.xlsx`.
- PPT dan gambar menampilkan nama dan NIK asli, hanya untuk internal.

## Rapikan layout halaman admin Laporan KPI Individu (9 Desember 2026)

Keluhan: halaman terasa rumit dan batas antar bagian tidak jelas.

### Masalah sebelumnya

- Dua kotak besar ditumpuk: 4 tab (persetujuan, KPI Wajib, Punishment/Reward) di atas, rekap karyawan di bawahnya, semua tampil bersamaan.
- Filter Periode ada di kotak bawah, padahal memengaruhi tab di atasnya.
- Tab Punishment/Reward menumpuk impor Excel, form manual, dan tabel tanpa batas jelas.
- Antrean persetujuan yang kosong tetap menampilkan pencarian dan nomor halaman.

### Perubahan

- Satu baris 5 tab: **Rekap Karyawan** (tampilan awal, dulu Persetujuan Target), Persetujuan Target KPI, Persetujuan Capaian, KPI Wajib, Punishment/Reward. Hanya isi tab aktif yang tampil.
- Periode pindah ke kanan atas. Menggantinya langsung memuat ulang seluruh halaman (dulu rekap dan persetujuan menunggu tombol Cari atau muat ulang).
- Tombol "Kembali ke Dashboard" dihapus (sudah ada di menu kiri).
- Punishment/Reward jadi 3 kartu: "1. Nilai dari Excel", "2. Atur manual", "Daftar Punishment/Reward".
- Kartu angka "Menunggu Persetujuan" bisa diklik untuk membuka tabnya.
- Antrean kosong hanya menampilkan pesannya.

### Pengerjaan & verifikasi

- Dikoding Gemini di `agy`, direview dan diuji Claude. Hanya view `laporan/kpi-individu/index.blade.php` yang berubah; tidak ada perubahan controller, route, atau database. Di server lain jalankan `npm run build`.
- Tes otomatis: 131 lulus, 4 gagal (kegagalan lama).
- Chrome pada salinan data, tanpa error. Data baru ada periode 2026, jadi ganti periode diuji dengan opsi 2025 sementara di browser.

### Catatan

- Di layar HP, baris tab perlu digeser ke samping.
- PPT panduan dan `screenshot-panduan-kpi/` (Downloads) sudah difoto ulang untuk tampilan baru (slide Admin SDM dan KPI Wajib).

## Rentang skor di tampilan Atasan 2 & Admin, tutorial Soft/Hard Comp di PPT (9 Desember 2026)

### Rentang skor (revisi atasan)

Permintaan: setelah Atasan 1 menilai (misal 3/4 atau 4/4), Atasan 2 perlu melihat arti tiap skor, yaitu rentang skor 1 sampai 4.

- `PenilaianCapaianApprovalController::formatList()` kini ikut mengirim `kriteria_skor_4..1` tiap KPI (dipakai daftar Atasan 2 dan Admin).
- Halaman Atasan 2 (`atasan/kpi/index.blade.php`): di bawah penilaian Atasan 1 tampil 4 kotak "Skor 4 ... Skor 1" berisi teks rentangnya. Skor yang dipilih Atasan 1 ditandai teal dan "(dipilih)".
- Halaman Admin, tab Persetujuan Capaian (`laporan/kpi-individu/index.blade.php`): kolom Skor Atasan menampilkan "/ 4" dan daftar rentang, skor terpilih ditebalkan.
- KPI yang rentang skornya kosong tidak menampilkan apa-apa.
- Tidak ada perubahan database atau route. Di server lain jalankan `npm run build`.

### PPT panduan

- `Panduan-Penggunaan-KPI-PAK-2026-v2.pptx` (Downloads) kini 103 slide: ditambah Bagian D (Soft Comp) dan Bagian E (Hard Comp) per peran (Admin, Karyawan), termasuk jam khusus dan rumus nilai, serta penjelasan rentang skor di slide Atasan 2 dan Admin.

### Operasional

- Server (port 8001, `APP_DEBUG=false`) dan tunnel Cloudflare dinyalakan ulang karena mati. Link berubah tiap tunnel dinyalakan ulang.

### Verifikasi & catatan

- Tes otomatis terakhir: 131 lulus, 4 gagal (kegagalan lama). Belum dijalankan ulang setelah edit JS di halaman Admin, tampilan sudah dicek lewat Chrome pada salinan data.
- Foto di PPT memuat nama pegawai asli dan satu permintaan jam khusus asli; hanya untuk internal.

## Impor KPI Penagihan & Vendi Riyanto, atur atasan (9 Desember 2026)

### KPI Departemen Penagihan

- File: `Review Roys_02 Penagihan Formulir KPI Individu - Dep Komersial ok REV1.xlsx`, perintah `kpi:import-excel --format=section`. Sheet acuan "VAM VP Pengendalian & PP to All" dilewati (`--skip-sheet`).
- 7 karyawan masuk, periode 2026, bobot masing-masing 100%: Edy Kiswantara TP97188 (20 KPI), Zulva An Nauva TP18350 (13), Putri Ariefa Sabrina TP18351 (17), Ratna Febrina TP19396 (17), M. Nur Fatoni TP16332 (15), Muhammad Nur Kholis TP19432 (15), Edi Wibowo TP18365 (15).
- Catatan: importer menunggu konfirmasi "Lanjutkan import?". Saat dijalankan tanpa terminal interaktif, tambahkan `--no-interaction`.

### Atasan Penagihan

- Edi Wibowo tadinya belum punya atasan 2026. Sekarang Atasan 1 = Edy Kiswantara (TP97188), atas konfirmasi user.
- Enam lainnya tetap di bawah Robby Ariesta Bram (SVP Komersial), termasuk Edy. Sempat diubah ke Edy lalu dikembalikan atas permintaan user.
- Konsekuensi: staf yang atasannya langsung Robby tidak punya atasan di atasnya, jadi alur Atasan 2 untuk mereka perlu dicek.

### KPI Vendi Riyanto

- File: `02 Penjualan All Wilayah - Formulir KPI Individu - Dep Komersial REV1.xlsx`. Yang baru hanya Vendi Riyanto (TP26462, Pelaksana Satu Asisten Area Manager Jawa Tengah I): 23 KPI, bobot 100%. Atasan: Mu'ammar As'adi (sudah terpasang).
- 56 sheet lain dilewati (sudah ada), 8 sheet dilewati karena NIK tidak ketemu: 2 sheet acuan VAM, David Marida (TP9434), Tiwit Y. Wardani (TP15294 STAF PEMULA), Adriani K. (TP16333 STAF PEMULA), Zulpan Iskandar (TP1234), dan 2 sheet kosong.

### Backup (folder Downloads)

- `backup-db_pak-sebelum-impor-penagihan-20261209_132731.sql`
- `backup-db_pak-sebelum-atur-atasan-penagihan-20261209_135413.sql`
- `backup-db_pak-sebelum-impor-vendi-20261209_135517.sql`

### Belum

- NIK David Marida, Tiwit, Adriani, Zulpan perlu dicek ke data pegawai atau pembuat Excel.
- Alur persetujuan untuk staf tanpa Atasan 2 perlu dicek.

### Hasil cek 4 NIK yang tidak ketemu (9 Desember 2026)

Keempatnya ada di sistem dan KPI 2026-nya sudah masuk dari impor sebelumnya. Sheet terlewati hanya karena NIK di Excel salah tulis; tidak ada data hilang, tidak perlu impor ulang.

| Sheet | NIK di Excel | NIK di sistem | Nama | KPI 2026 |
|---|---|---|---|---|
| David M | TP9434 | TP19434 | David Marida | 23 |
| Tiwit | TP 15294 (STAF PEMULA) | TP15294 | Tiwit Yogi Wardani | 15 |
| Adriani | TP16333 (STAF PEMULA) | TP16333 | Adriani Kusumadanti | 14 |
| Zulpan Iskandar | TP1234 | TP16334 | Zulpan Iskandar | 23 |

- Atasan keempatnya sudah terisi: David → Sulistiyo Wahyudi, Tiwit → Purbo Sulistyo, Adriani → Teten Andrianto, Zulpan → Candra Wahyu W.
- Sheet sisa yang memang tidak perlu diimpor: 2 sheet acuan VAM dan 2 sheet kosong ("PPD Luar Jawa", "Adm Penj Pelaksana").
- Tindak lanjut: pembuat Excel perlu memperbaiki NIK di filenya. Item "NIK David, Tiwit, Adriani, Zulpan perlu dicek" di bagian Belum di atas sudah selesai.

## Impor KPI Perencanaan & Korporasi (10 Desember 2026)

- File: `Review Roys_02 Perencanaan & Korpo - formulir KPI Individu - Dep Komersial REV1.xlsx`, perintah `kpi:import-excel --format=section`. Sheet acuan "VAM VP Perencanaan PJ&K to All" dilewati (`--skip-sheet`).
- 11 karyawan masuk, periode 2026, bobot masing-masing 100%: Robby Ariesta Bram 2166527 (27 KPI), Tomi Putrawijaya TP11218 (26), Nabilla S. J. TP16331 (19), Riki Marta S. TP16321 (16), Bayu Y. TP15292 (15), Rizki Tika Mawarni TP19399 (15), Arvin Lingga Pramudita TP18386 (15), Yoga B. K TP18393 (13), Wajiran TP11221 (13), M. Rudy Santoso TP15286 (13), Yazidul Huda TP18352 (13).
- Atasan sudah terisi dari sebelumnya: Robby di bawah Grastayana Suki, Tomi di bawah Robby, sembilan staf lain di bawah Tomi. Tidak ada yang diubah.

### Kasus Arvin (bobot 130% di file pertama)

- Di Excel pertama, KPI "Proses Administrasi penjualan" (bobot 30) tertulis sebagai induk, dan sub-KPI a/b/c (masing-masing 10) ikut dihitung, jadi total 130%.
- Arvin ditahan dulu (10 lainnya diimpor lebih dulu). Setelah HR merevisi Excel (baris induk dihapus, sub-KPI jadi 3a/3b/3c), Arvin diimpor: 15 KPI, bobot 100%.
- Pelajaran: kalau importer melapor bobot lebih dari 100%, cek baris induk yang bobotnya sama dengan jumlah sub-KPI a/b/c.

### Backup (folder Downloads)

- `backup-db_pak-sebelum-impor-perencanaan-korpo-20261210_075836.sql`
- `backup-db_pak-sebelum-impor-arvin-20261210_081000.sql`

## Tampilan badge sub KPI & impor pengajuan KPI dari Excel oleh karyawan (10 Desember 2026)

### Badge sub KPI di halaman KPI Karyawan

- Badge di sebelah nama KPI sekarang menampilkan **sub** (KPI Cascade, KPI Strategis Unit, KPI Operasional, KPI Wajib), bukan lagi tipe ("Teknis Unit Kerja"). Baris teks "Sub : ..." yang jadi dobel dihapus.
- Tiap sub punya warna sendiri, dipilih beda dari warna status approval: Cascade indigo, Strategis ungu, Operasional cyan, Wajib magenta, lainnya abu-abu (kelas `badge-sub-*` di `resources/css/app.css`).
- Judul dan badge sejajar; kalau judul panjang, kedua badge turun bersama ke baris bawah sebagai satu kelompok. Jarak judul-badge 12px.
- Halaman Atasan dan Admin tidak berubah (di sana `tipe_kpi` hanya muncul sebagai baris detail). Di server lain jalankan `npm run build`.

### Impor pengajuan KPI dari Excel (karyawan)

- Tombol "Impor dari Excel" di sebelah "+ Tambah KPI Baru" (halaman KPI Karyawan). Alur: pilih file formulir KPI Individu (.xlsx, maks 2 MB), "Periksa File" (pratinjau: periode, jumlah KPI, total bobot, peringatan, daftar KPI), lalu "Ajukan ke Atasan".
- Route `POST /kpi-individu/impor` (`kpi.impor`), method `KpiIndividuController::imporExcel`, parameter `konfirmasi` 0 = pratinjau, 1 = simpan. Middleware sama dengan `store()`.
- Aturan: hanya sheet dengan NIK akun yang login yang dibaca (selain itu ditolak: "NIK di file tidak sesuai akun Anda"); ditolak kalau sudah punya KPI di periode itu; ditolak kalau total bobot melebihi 100% (cek `cekCapBobot` dalam transaksi + `lockForUpdate`); KPI non-Wajib masuk `menunggu_atasan`, KPI Wajib `aktif`. Berlaku sama untuk admin (hanya untuk NIK sendiri).
- Format formulir HR dikenali otomatis (`section`, `flat`, `section-flat`, `matriks-vam`) lewat `KpiExcelParser::deteksiFormat()`. Diperiksa pada 268 sheet dari 14 file contoh: hasil parse identik dengan format yang dipakai selama ini.
- Refaktor: logika baca Excel dipindah dari perintah artisan ke `app/Services/KpiExcelParser.php`. Perintah `kpi:import-excel` memakai service yang sama dan perilakunya tidak berubah.

### Pengerjaan & verifikasi

- Dikoding Gemini di `agy`, direview dan diuji Claude. Tes otomatis: 139 lulus, 4 gagal (kegagalan lama). Tes baru: `tests/Feature/ImportKpiSendiriTest.php` (8 tes).
- Uji di Chrome pada salinan data dengan file asli Arvin: file orang lain ditolak, file sendiri tampil pratinjau lalu masuk 15 baris (8 menunggu atasan, 7 KPI Wajib aktif), bobot 100%. Pesan sukses diubah dari "15 baris" menjadi jumlah KPI utama; setelah itu belum diuji ulang di browser.

### Catatan

- NIK di sel Excel yang ditulis dengan teks tambahan (mis. "TP16333 (STAF PEMULA)") tidak cocok dengan akun, sama seperti impor HR; karyawan perlu merapikan NIK di filenya.
- Belum ditambahkan ke PPT panduan.

## Istilah Triwulan (TW 1-4) & tombol Revisi merah (10 Desember 2026)

### Q1-Q4 diganti Triwulan / TW 1-4

- Semua label yang tampil ke pengguna: "Q1".."Q4" jadi "TW 1".."TW 4" (KPI Yearly di Q4 tetap "Tahunan"). Kata "kuartal" di teks, judul, dan pesan error jadi "triwulan".
- Nilai internal (kolom database, kunci `Q1..Q4`, value dropdown) TIDAK diubah, jadi data lama aman. Hanya tampilan yang berubah.
- Titik utama: fungsi `pakNamaKuartal` di `public/js/error-helper.js` (dipakai halaman karyawan, atasan, admin). Sisanya diubah per view: form upload capaian, dashboard, Setting (opsi "Triwulan aktif" tampil "TW n"), form KPI (frekuensi), reset KPI, panduan, dan pesan validasi di `KpiIndividuController`, `SimpanSettingRequest`, `UploadCapaianKuartalRequest`.
- Tes `KpiUploadCapaianTest` disesuaikan dengan pesan baru ("hanya diisi pada TW 4").
- Belum dicek: teks di file export PDF/Excel dan PPT panduan (screenshot lama masih "Q1-Q4").

### Tombol Revisi merah

- Tombol "Revisi" di kartu KPI karyawan (usulan KPI dikembalikan, atau evidence dikembalikan atasan) kini merah penuh, teks putih (kelas `btn-ikon-teks-revisi` di `resources/css/app.css`, jenis `revisi` di `pakTombolIkon`). Badge status "Perlu Revisi" tetap kuning.
- Diuji di Chrome pada salinan data dengan satu KPI berstatus revisi. Di server lain jalankan `npm run build`.

## Soft recommendation skor saat Atasan 1 menilai (10 Desember 2026)

- Di modal "Nilai Capaian" (halaman Atasan, `atasan/kpi/index.blade.php`), tombol skor 1-4 yang cocok dengan persentase capaian karyawan diberi warna pucat (teal muda) dan tulisan "REKOMENDASI". Hanya saran: atasan bebas memilih skor lain. Tombol yang dipilih tetap hijau tua, tombol rekomendasi tetap pucat.
- Cara hitung (`hitungSkorRekomendasi`, di sisi tampilan saja, tanpa perubahan database/controller): ambil batas bawah persen dari teks kriteria skor 4, 3, 2 KPI itu (mis. "90%-100%", "80%-<90%"), lalu pilih skor tertinggi yang batas bawahnya tercapai; di bawah batas skor 2 = skor 1.
- Tidak ada rekomendasi (tombol biasa) kalau: kriteria bukan persen (mis. "10 - 9 LHA", "Tepat waktu"), kriteria tidak naik berurutan dari skor 2 ke 4 (mis. KPI minimize "<=95%", ">95%-98%"), atau karyawan tidak punya target sehingga persen capaian kosong. Sengaja tidak menebak supaya tidak salah rekomendasi.
- Diuji di Chrome pada salinan data (capaian 50%, kriteria 55%/45%/25%: tombol 3 direkomendasikan). Di server lain jalankan `npm run build`.

## Pesan petunjuk di form Upload Capaian (10 Desember 2026)

- Di jendela "Upload Capaian Triwulan" (`kpi/index.blade.php`), tepat di atas kolom pilih file dokumen, ditambah kotak pesan merah (latar merah muda, teks merah): "Silakan unggah bukti atas kinerja Anda. Apabila bukti berupa rekapitulasi, mohon dibubuhi tanda tangan atasan Anda."
- Hanya perubahan tampilan, tidak ada aturan baru: sistem tidak memeriksa apakah rekapitulasi sudah bertanda tangan. Di server lain jalankan `npm run build`. Belum dilihat di browser.

## Soft Comp: pilihan tambahan SVP/VP/AVP & perapian penugasan 5 wajib + 3 pilihan (10 Desember 2026)

### Pilihan tambahan untuk SVP / VP / AVP

- Aturan dasar tidak berubah: tiap penilai menilai maksimal 8 orang = 5 wajib (1 departemen, anggota tim dulu) + 3 pilihan sendiri (lintas departemen, 1 direktorat, maks 2 per departemen, 1 orang maks dipilih 3 penilai).
- Baru: penilai berjabatan SVP, VP, atau AVP juga bisa memilih semua orang dengan level jabatan yang sama di seluruh perusahaan (lintas direktorat): SVP memilih SVP, VP memilih VP (termasuk "Pjs. VP"), AVP memilih AVP. Menambah, bukan mengganti; memakai jatah 3 yang sama. Level dibaca dari teks `users.jabatan` (`PilihanPenilaiSoftComp::levelPimpinan`, regex `^(Pjs?\.\s*)?(SVP|VP|AVP)\b`). Data nyata: 7 SVP, 16 VP, 2 AVP.
- Tampilan (`penilaian-soft-comp/index.blade.php`): blok "Sesama SVP/VP/AVP (lintas direktorat)" berisi semua kandidat sejabatan (tidak diacak) dengan tombol Pilih; daftar acak se-direktorat dan "Acak Lagi" tetap. Endpoint `kandidat` kini juga mengirim `label_level` dan `sesama_level`.
- Dikoding Gemini di `agy`, direview Claude. 5 tes baru di `PilihanPenilaiSoftCompTest`. Diuji di Chrome (akun SVP Komersial melihat 6 SVP lain; staf biasa tidak melihat blok itu).

### Perapian penugasan lama (komposisi salah)

- Temuan: sekitar 55 penilai menyimpang dari 5 wajib + 3 pilihan, mis. TP19417 (Roys) 3 wajib + 5 pilihan. Penyebab: penugasan dibuat sebelum sebagian pegawai dipindah departemen/direktorat, jadi pasangan lama menjadi basi (yang pindah ke Komersial jatuh ke daftar "pilihan").
- Perintah baru `php artisan softcomp:rapikan-penilai {periode} [--dry-run] [--detail=NIK]` (`RapikanPenilaiSoftComp.php`): (1) hapus pasangan pilihan yang lintas direktorat dan kelebihan pilihan di atas 3; (2) lengkapi wajib sampai 5 dari rekan satu departemen (bawahan langsung lebih dulu, beban terendah dulu). Pasangan yang sudah punya sesi penilaian tidak pernah dihapus. Satu transaksi, idempoten (dijalankan ulang = tidak ada perubahan).
- Diterapkan ke data asli periode 2026: 80 pasangan dihapus (70 lintas direktorat, 10 kelebihan >3), 139 pasangan wajib ditambah, 73 baris berubah. Hasil: Roys 5 wajib + 3 pilihan. Backup: `backup-db_pak-sebelum-rapikan-penilai-20261210_151324.sql` (Downloads).
- Sisa: 17 penilai tetap kurang dari 5 wajib: 5 orang di departemen kecil (1 rekan aktif: TP03198, TP17348, TP06202, TP01194, TP07204), akun TEST001 (tanpa departemen), dan 11 orang yang rekannya sudah penuh kuota (TP19408, TP19412, TP19431, TP19437, TP18385, TP19427, TP18379, TP18380, TP11227, TP18367, TP11224).
- Catatan: 2 pegawai nonaktif (TP07203, TP10217) masih menempati 5 slot penilai masing-masing, ikut menyebabkan sebagian rekan Komersial dan Riset & Pengembangan kehabisan target; belum dibersihkan. Perintah ini tidak mengubah generator awal; untuk periode baru, jalankan `softcomp:generate-penilai` lalu cek hasilnya.
- Tes: 150 lulus, 4 gagal (kegagalan lama).

## Bersihkan slot penilai Soft Comp milik pegawai nonaktif (2026-12-11)
- Pegawai nonaktif TP07203 dan TP10217 masih menempati 5 slot penilai masing-masing di baris orang lain, dan punya baris penilai sendiri.
- Backup: `~/Downloads/backup-db_pak-sebelum-bersih-nonaktif-20261211_073351.sql`.
- Dua baris milik mereka dihapus; slot mereka di 12 baris lain dikosongkan lalu slot dirapatkan ke kiri.
- `softcomp:rapikan-penilai 2026` dijalankan lagi untuk mengisi slot wajib yang bebas (10 pasangan wajib baru).
- Tidak ada sesi penilaian (`penilaian_soft_comp`) yang terdampak.

## Soft Comp: perapian v2 — pangkas pilihan masuk >3 & tukar pasangan wajib (2026-12-11)
- Aturan akhir: tiap orang punya **5 penilai wajib + maks 3 penilai pilihan** (total 8 slot). Sistem pilih sudah menjaga "siapa cepat dia dapat": baris target dikunci saat dipilih dan orang ke-4 ditolak (`PilihanPenilaiSoftComp::MAKS_DIPILIH = 3`). Yang berlebih hanya data lama (mis. TP18357 punya 5 pilihan masuk, slot penuh 8 sehingga wajib rekan tidak muat).
- `softcomp:rapikan-penilai` (agy) ditambah dua tahap:
  - **Langkah 1c**: pilihan MASUK per target >3 dibuang, yang dipertahankan slot paling awal; pasangan yang sudah punya sesi tidak disentuh.
  - **Langkah 2c, tukar pasangan** (augmenting path, swap tunggal + fallback 2 langkah, maks 1000 iterasi): penilai yang kurang wajib mengambil target penuh, penilai lama dipindah ke target yang masih kosong. Tidak membuat penilai lain turun di bawah 5.
- Ringkasan perintah menampilkan "kelebihan pilihan masuk >3: N" dan "tukar pasangan: N".
- Tes: 10 tes `RapikanPenilaiSoftComp` lulus; total 154 lulus, 4 gagal lama.
- Diterapkan ke data asli 2026 (backup `backup-db_pak-sebelum-rapikan-v2-20261211_080100.sql`): 11 pasangan dihapus (kelebihan pilihan masuk), 15 wajib ditambah (2 lewat tukar pasangan).
- Catatan: tahap tukar membuat perintah ~5–7 menit pada data asli (loop bersarang). Belum dioptimasi.
- Sisa yang belum 5 wajib (batas aturan, bukan bug): 5 departemen berisi 2 orang (TP03198, TP17348, TP06202, TP01194, TP07204), TEST001 (tanpa departemen), dan departemen kecil yang satu anggotanya sudah menerima penilai wajib dari bawahan di departemen lain sehingga kuota wajib masuk 5 penuh (contoh TP18367/2115300).

## Soft Comp: pilihan jawaban berlabel 0–5 dan urutan tetap (2026-12-11)
- Sistem lama (`soal.php`) mengacak opsi (`order by rand()`), berlabel huruf A–F, bobot disembunyikan. Sistem baru sempat meniru itu.
- Revisi: opsi diurutkan tetap menurut bobot menaik 0→5 (0 = "Tidak menunjukkan …", 5 = "Mendorong …"), lencana tiap opsi menampilkan angka bobot, halaman review menulis "Jawaban 3" (bukan huruf). Tombol "Lihat penjelasan" tetap.
- Hanya `penilaian-soft-comp/show.blade.php` yang berubah (agy); backend, perhitungan skor, dan CSS tidak diubah. Tes SoftComp: 35 lulus.
- Konsekuensi disengaja: peserta kini melihat angka, jadi bisa cenderung memilih angka tinggi. Panduan/PPT yang masih menyebut huruf A–F perlu diperbarui.
- Dicek di Chrome (headed, salinan DB, akun TP19417): urutan opsi 0→5 tetap di 3 soal dan setelah reload, lencana berupa angka, halaman review menulis "Jawaban 2/3/4". Server & DB tiruan sudah dihapus.

## Soft Comp: soal & standar per jabatan mengikuti Matriks KKJ — Departemen Administrasi Keuangan dulu (2026-12-11)
- Sumber: `Downloads/2.1 MATRIKS KKJ SOFT COMPETENCY TAHUN 2026 - kirim.xlsx`, sheet "Adm Keu". Kolom Excel = 21 kompetensi (SS, Inn, Ing, TW | BA, ST, DEV, DE, CL, AT, CT, TE, BPO | INF, CO, SCF, SCT, RB, FLX, IC, OA), urutannya sama dengan `soal_soft_comp` id 1–21.
- Sel terisi = kompetensi itu berlaku untuk jabatan dengan `std` = angka di sel; sel kosong = `std` 0 (tidak muncul untuk penilai, lewat scope `berlaku()`). Contoh: SVP → semua peran kecuali BPO.
- Diterapkan ke 12 jabatan departemen id 5 (backup `backup-db_pak-sebelum-matriks-kkj-admkeu-20261211_081907.sql`). Hasil (soal aktif / std): SVP 17/5; VP Akuntansi & Anggaran 16/4; VP Keuangan 16/4; VP Evaluasi Strategik & Big Data 18/4; Staf Muda TI 14/3; Staf Pemula (Akuntansi, Anggaran & Pelaporan, Pajak, Evaluasi) 12/2; Pelaksana Satu Akuntansi 12/1; Pelaksana Satu & Muda Perbendaharaan 11/1.
- Pemetaan nama jabatan DB ↔ Excel (ditebak, perlu konfirmasi): "Pjs. Staf Pemula X" memakai baris Staf Pemula X; "Pelaksana Satu/Muda …" memakai baris "Pelaksana …" (Excel hanya punya "Pelaksana"); "Staf Muda Teknologi Informasi" memakai baris 28 yang di Excel berlabel "Staf Pemula Teknologi Informasi" tapi berstd 3 (diduga salah ketik, ada dua baris berlabel sama).
- Efek samping: nilai `std` lama (SVP 4, VP 3, staf 1) diganti angka matriks (SVP 5, VP 4, staf 2–3, pelaksana 1), jadi skor gap berubah untuk departemen ini. Tidak ada sesi penilaian Adm Keu yang sudah berjalan.
- Blok kedua di sheet ("Staf Madya/Muda/Pemula/Pelaksana Departemen Administrasi Keuangan") tidak dipakai karena tidak ada jabatan itu di DB.
- Belum dibuat command reusable; skrip sementara untuk departemen lain tinggal ganti nama sheet dan peta jabatan.
- Dicek di Chrome (headed, salinan DB): TP19408 menilai SVP Administrasi Keuangan (Alfa Primasatya, 2125364) → 17 soal: SS Inn Ing TW | BA ST DEV DE CL AT CT TE | INF CO SCT IC OA (tanpa BPO, SCF, RB, FLX), sesuai matriks. Server & DB tiruan sudah dihapus.

## Soft Comp: tampilan opsi jawaban diringkas (2026-12-11)
- Opsi 0–5 ditampilkan sebagai grid 3 kolom × 2 baris (0 1 2 / 3 4 5; 1 kolom di layar sempit), angka di atas teks. Tombol "Lihat penjelasan" dihapus dari tampilan penilai (kolom `keterangan` di database tidak diubah).
- File: `penilaian-soft-comp/show.blade.php` (renderSoal) dan kelas `.wizard-opsi-grid` di `resources/css/app.css` (perlu `npm run build`).
- Dicek di Chrome (headed, salinan DB): 6 kartu di posisi 3×2, tidak ada teks "Lihat penjelasan". Server & DB tiruan dihapus. Tes SoftComp lulus.

## Soft Comp: Matriks KKJ — Departemen SDM & Tata Kelola (2026-12-11)
- Sheet "SDM & Tata Kelola" diterapkan ke 21 jabatan departemen id 11 dengan skrip yang sama seperti Adm Keu (sekarang parametrik lewat env `SHEET` dan `PETA`; belum dijadikan command). Backup: `backup-db_pak-sebelum-matriks-kkj-sdm-20261211_083236.sql`.
- Pemetaan: semua nama jabatan DB punya padanan di Excel (beda hanya koma). "Pelaksana Satu/Muda X" memakai baris "Pelaksana X"; "Pelaksana/Staf … Kepala Satuan Pengamanan" memakai baris 9–10 blok kedua.
- Hasil (soal aktif / std): SVP 18/5 (tanpa TE, SCF, SCT; BPO ikut); VP Hukum & VP SDM-Umum 17/4; Staf Muda 11–14/3; Staf Pemula 11–15/2; Pelaksana 10–13/1.
- Sesi uji yang sudah ada di departemen ini hanya berisi jawaban soal 1–3 (kompetensi inti, berlaku untuk semua jabatan), jadi tidak terdampak.
- Dicek di Chrome (headed, salinan DB): TP18366 menilai SVP SDM & Tata Kelola → 18 soal: SS Inn Ing TW | BA ST DEV DE CL AT CT BPO | INF CO RB FLX IC OA, sesuai baris Excel. Server & DB tiruan dihapus.

## Soft Comp: petunjuk pengisian di atas judul soal (2026-12-11)
- Di halaman Isi Penilaian Soft Comp (`penilaian-soft-comp/show.blade.php`, `renderHeader`) ditambah kotak biru muda di ATAS tulisan "Soal n dari N" (bukan di atas judul soal; hanya tampil saat mengisi, tidak di layar review): "Pilih jawaban yang paling menggambarkan kondisi nyata karyawan yang Anda nilai."
- Dicek di Chrome (headed, salinan DB); server & DB tiruan dihapus. Perlu `npm run build` di server lain.

## Soft Comp: Matriks KKJ — semua departemen sisanya (2026-12-11)
- Sheet SPI, Rantai Pasok, Riset, Produksi, Komersial, PM PPM, STAF DIREKTORAT, DPB diterapkan sekaligus lewat skrip pencocokan nama otomatis (`semua.php` di scratchpad): nama jabatan DB dinormalisasi (hapus "Pjs./Pj.", tanda baca, "&"; "Pelaksana Satu/Muda" → "Pelaksana"; "Pengadaan Dalam/Luar Negeri" → "Pengadaan Barang …"; "DPB PT Yasida Makmur Abadi" → "Diperbantukan"; semua jabatan "Area Manager" → baris Area Manager, "Asisten Area Manager" → baris Asisten Area Manager) lalu dicocokkan ke baris Excel. Backup: `backup-db_pak-sebelum-matriks-kkj-semua-20261211_084006.sql`.
- Hasil: 133 jabatan diperbarui (ditambah 12 Adm Keu + 21 SDM sebelumnya = 166 dari 169 jabatan). Tidak ada jawaban tersimpan untuk soal >4, jadi sesi berjalan tidak terdampak.
- Asumsi Komersial: baris Excel "Area Manager Wilayah I" dan "Wilayah II" (juga Asisten) isinya identik, jadi jabatan per daerah cukup dipetakan ke satu baris. "Staf Muda/Pemula Area Manager X" memakai baris Area Manager (std 3); "Staf Pemula/Pelaksana Satu/Muda Asisten Area Manager X" memakai baris Asisten Area Manager (std 2) — Excel tidak punya baris Pelaksana untuk Asisten AM; "Pelaksana Satu Area Manager Kalimantan" memakai baris Area Manager (std 3). Perlu konfirmasi HR.
- Tidak diubah: 3 jabatan Direktur (Utama, Keuangan, Operasi) karena Excel hanya punya "Staf Utama Direktorat X"; standarnya masih seperti sebelumnya (21 soal, std 5).
- Tiga jabatan Produksi (AVP Pabrik I/II std 3, VP Operasional Produksi std 4) memang berisi ke-21 kompetensi menurut Excel.
- Dicek di Chrome (headed, salinan DB): TP11222 menilai Anas Afandi (Staf Muda Area Manager Jawa Timur & Bali) → 19 soal (tanpa TE dan BPO), sesuai baris Area Manager. Server & DB tiruan dihapus.
- Konfirmasi user (2026-12-11): pemetaan Komersial (kelompok A–D: Area Manager std 3, Asisten Area Manager std 2, termasuk pelaksana asisten & Pelaksana Satu Area Manager Kalimantan) dipakai apa adanya, tidak diubah. Nama jabatan di DB (`jabatan.nama` dan `users.jabatan`) sudah ditulis lengkap "Area Manager", tidak ada singkatan "AM"/"AAM" di data maupun kode; singkatan "AM" hanya dipakai di ringkasan chat. Aturan: jangan menyingkat jabatan di data user.

## Program Pengembangan: dinilai Soft Comp oleh rekan departemen asal, jabatan diberi "(Pengembangan)" (2026-12-11)
- Sumber: `Downloads/Formulir Penilaian Program Pengembangan_Per November 2026.xlsx` (2 sheet: PPD & KPD, Aplikator; 24 NIK, ditempatkan di Dep. Komersial).
- Temuan: 18 dari 24 punya jabatan master di departemen lain (Produksi 8, SDM & Tata Kelola 5, Rantai Pasok 3, Riset & Pengembangan 2) tetapi `users.departemen_id` berisi Departemen Komersial, sisa artefak data. Departemen di tabel `users` hanya dipakai Soft Comp (penilai wajib = satu departemen, kandidat pilihan, status), bukan KPI (KPI lewat `atasan_karyawan` dan `kpi_individu`), jadi KPI mereka tetap ikut Komersial.
- Perubahan:
  - Migrasi `2026_12_11_100000_add_pengembangan_to_users` (kolom boolean `users.pengembangan`, default false). `User::namaJabatanTampil()` menambah akhiran " (Pengembangan)"; dipakai `PegawaiController` (daftar pegawai dan update) supaya akhiran tidak hilang bila admin mengedit pegawai.
  - Data (backup `backup-db_pak-sebelum-pengembangan-20261211_085418.sql`): 18 pegawai → `departemen_id`/`iddep`/`departemen` dikembalikan ke departemen jabatan masternya, `users.jabatan` diberi " (Pengembangan)", `pengembangan`=1. Contoh: Siti Khalimah (TP16340) → SDM & Tata Kelola, "Staf Pemula Kepatuhan & Manajemen Risiko (Pengembangan)"; Naylu (TP18378) → SDM & Tata Kelola.
  - `softcomp:rapikan-penilai 2026` dijalankan ulang supaya penilai wajib mereka = rekan departemen asal.
- Tes: `UserNamaJabatanTampilTest` (2) + tes SoftComp lulus.
- Belum: 6 orang di file yang jabatannya sudah di Komersial/Riset (TP18383, TP19416, TP15291, TP15282, TP20459, TP07206 Kharis Haryono = VP Pengembangan & Perijinan Produk) tidak diubah dan tidak diberi label — menunggu konfirmasi apakah mereka juga "(Pengembangan)". Belum ada kotak centang "Program Pengembangan" di form Pegawai (penanda diisi lewat data). Ekspor/laporan yang membaca `jabatanRef->nama` masih menampilkan nama jabatan tanpa akhiran.
- Hasil `softcomp:rapikan-penilai 2026` setelah perubahan ini: 33 pasangan dihapus (32 lintas direktorat, 1 kelebihan >3), 45 wajib ditambah (14 lewat tukar pasangan). Contoh Siti Khalimah (TP16340) kini dinilai Fensian Bhakti Adi, Ida Febriaty Simanjorang, Naylu, Awan Darmawan (semuanya SDM & Tata Kelola), plus Anas Afandi (Komersial) dan Mochamad Rizki Andriyan (Rantai Pasok) yang bukan rekan departemen.
- Tindak lanjut (2026-12-11): enam NIK lain di file (TP18383, TP19416, TP15291, TP15282, TP20459, TP07206) memang tercantum di Excel, jadi ikut diberi `pengembangan`=1 dan jabatan "(Pengembangan)" (departemen tidak berubah). Total 24 peserta.
- Form Master Data → Pegawai: kotak centang "Program Pengembangan" (`f_pengembangan`); admin bisa menandai/mencabut kapan saja. `SimpanPegawaiRequest` menerima `pengembangan` (boolean), `PegawaiController` store/update menyimpan flag dan memasang/mencabut akhiran di `users.jabatan`; departemen & jabatan master tidak diubah. Tes `PegawaiPengembanganTest` (tambah, edit tanpa dobel akhiran, cabut). Total tes 157 lulus + 4 gagal lama. Dicek di Chrome (salinan DB): form Siti Khalimah tercentang, setelah dicabut label hilang. Perlu `npm run build` hanya jika ada kelas baru (tidak ada).
- Cek Siti Khalimah (TP16340): TIDAK ada masalah. Penilainya 6: 4 rekan SDM (Fensian, Ida, Awan, Naylu) + Anas Afandi (Atasan 1-nya di `atasan_karyawan`, wajib) = 5 wajib, plus Mochamad Rizki Andriyan (Rantai Pasok) = 1 pilihan. Hitungan "wajib" sebelumnya keliru karena hanya menghitung satu departemen dan tidak menghitung atasan. Sisa kekurangan di SDM berasal dari sisi penilai: Naylu dan Awan masih 4 dari 5 tugas wajib. Satu-satunya target dengan slot wajib kosong hanya Siti dan Ahmad Agung; keduanya sudah mereka nilai atau (Agung) sudah penuh 5 wajib termasuk atasannya, jadi tidak ada pasangan baru yang sah.

## Laporan Penilaian Gabungan (PAK): kolom Justifikasi sebaran kategori per departemen (2026-12-11)
- Keputusan user: aturan hanya PERINGATAN (tidak memblokir), tanpa kurva/persentase ideal — cukup keempat kategori (A Sangat Baik, B Baik, C Sedang, D Kurang; pakai kategori yang sudah ada) terisi, berapa pun jumlahnya (D cukup 1 orang); tombol hanya di baris SVP.
- `laporan/nilai-pak/index.blade.php` (murni sisi tampilan, tanpa perubahan backend): kolom baru "Justifikasi" di sebelah Nilai PAK. Baris SVP (jabatan diawali SVP / Pjs. SVP) punya tombol; klik membuka panel "Justifikasi Sebaran Penilaian — {Departemen}" berisi batang jumlah A/B/C/D, daftar nama per kategori, dan status: hijau "Sebaran lengkap" atau kuning "belum ada karyawan di kategori X" (tombol bertanda "!" kuning bila belum lengkap, hijau bila lengkap, abu-abu bila belum ada nilai final sama sekali).
- Yang dihitung: karyawan satu departemen (nama departemen di `users.departemen`) selain SVP-nya sendiri, yang punya data nilai dan Nilai PAK final. Dipisah dan tidak dihitung: "belum final" (KPI menunggu approval) dan "belum ada data nilai" (KPI/Soft/Hard semua kosong), agar tidak mengisi kategori D palsu. Karyawan dengan KPI 0% tapi bukan null tetap terhitung D sesuai perhitungan yang sudah ada.
- Kelas baru `.btn-outline-warning` di `resources/css/app.css` (perlu `npm run build`).
- Dicek di Chrome dua kali (headed, salinan DB, sebaran uji disuntikkan lewat respons laporan di browser, DB tidak diubah): Produksi tanpa D → peringatan "belum ada ... D"; SDM & Tata Kelola 6/6/6/6 → lengkap; Rantai Pasok semua A → peringatan "B, C, D". Batang sejajar dan tombol satu baris.
- Belum: Export PDF/Excel belum memuat kolom Justifikasi; belum ada kolom isian teks justifikasi oleh SVP (hanya tampilan sebaran).
- Export PDF & Excel Laporan PAK kini punya kolom "Justifikasi" (2026-12-11). Logika di `NilaiPakCalculator::tambahJustifikasi()` (static, aturan sama dengan tombol di layar): baris SVP berisi "Lengkap (A:n, B:n, C:n, D:n)", "Belum lengkap: tidak ada X, Y (A:..)" atau "Belum ada nilai final"; baris lain "-". Dipakai `LaporanNilaiPakController::exportPdf/exportExcel`, `LaporanNilaiPakExport` (kolom ke-12) dan `laporan/nilai-pak/pdf.blade.php`. Tes `NilaiPakJustifikasiTest` (3). Dicek dengan mengunduh file asli dari aplikasi (salinan DB): Excel (kolom + isi SVP Produksi) dan PDF dibuka di Chrome. Sekalian memperbaiki subjudul PDF "Departemen Departemen X" menjadi "Departemen X".

---

## Penyesuaian Justifikasi Nilai PAK (11 Des 2026)

**Tujuan:** kalau SVP/atasan menilai semua bawahannya bagus (mis. semua A), admin bisa menyesuaikan nilai PAK per karyawan supaya sebaran A/B/C/D dalam 1 departemen merata. Hanya peringatan, tidak memblokir.

**Cara pakai:** Laporan Nilai PAK → baris SVP → tombol **Justifikasi**. Panel berisi:
- banner status satu baris (kategori yang belum ada, mis. "Belum ada karyawan di kategori D"),
- grafik batang 4 kategori (A Sangat Baik, B Baik, C Sedang, D Kurang) satu warna teal, penanda abu "sebelum" vs "sesudah", kotak putus-putus "belum ada" untuk kategori kosong,
- tabel: Nama/NIK, Jabatan, Nilai PAK, Justifikasi (stepper −/+ langkah 0,05), Alasan, Nilai Akhir + badge kategori akhir,
- tombol Reset dan **Simpan Justifikasi**.

**Aturan (keputusan saya, perlu dikonfirmasi):**
- Hanya admin; batas penyesuaian ±3,00 (dinaikkan dari ±0,30 menjadi ±1,00 pada 11 Des 2026, lalu ±3,00 pada 13 Des 2026), kelipatan 0,05.
- Alasan wajib (min 5 karakter) kalau penyesuaian ≠ 0. Nilai 0 = hapus penyesuaian.
- Nilai akhir = nilai PAK + penyesuaian, dibatasi 0–4; kategori dihitung ulang dari nilai akhir.
- Kelengkapan A/B/C/D dinilai dari nilai akhir.

**Teknis:**
- Tabel baru `penyesuaian_pak` (nik, periode, nilai, alasan, diubah_oleh, unique nik+periode); migration `2026_12_11_110000_create_penyesuaian_pak_table`. **Sudah dijalankan di db_pak** (backup: `~/Downloads/backup-db_pak-sebelum-penyesuaian-pak-20261211_094024.sql`).
- `NilaiPakCalculator`: konstanta `BATAS_PENYESUAIAN`, key baru `penyesuaian`, `alasan_penyesuaian`, `nilai_akhir`, `kategori_akhir`. Key lama `nilai_pak` dan `kategori` tetap nilai asli.
- Endpoint `POST /laporan/nilai-pak/penyesuaian` (`laporan.nilai-pak.penyesuaian`, throttle 30/menit, admin).
- Tabel utama: kolom Kategori memakai kategori akhir (+ label kecil "disesuaikan"); Rincian menampilkan penyesuaian dan nilai akhir.
- Export Excel dan PDF: kolom Penyesuaian dan Nilai Akhir setelah Nilai PAK, plus kolom Justifikasi.
- Tes: `tests/Feature/PenyesuaianPakTest.php` (7), `tests/Unit/NilaiPakJustifikasiTest.php`. Seluruh suite: 168 lulus, 4 gagal lama (ExampleTest, 2× KpiIndividuValidasiTest, KpiUploadCapaianTest).
- Dicek di Chrome (headed, DB klon): grafik, stepper, validasi alasan kosong, simpan berhasil; semua kolom muat di 1280px tanpa scroll samping.

### Tambahan: alur "Admin buka, SVP isi" (11 Des 2026)

- Tombol **Justifikasi** admin di baris SVP sekarang **membuka tugas** untuk SVP itu (tabel `justifikasi_dibuka`: nik_svp, periode, dibuka_oleh, unique nik_svp+periode). Panel admin menampilkan status "Sudah dibuka untuk SVP" + tombol **Tutup akses SVP** (`POST /laporan/nilai-pak/justifikasi/buka|tutup`).
- Akun SVP (`akses=atasan` + jabatan SVP) mendapat menu **Justifikasi Nilai PAK**, kartu "Perlu ditindak" di dashboard, dan notifikasi. Halaman `/justifikasi` berisi banner, grafik, dan tabel yang sama dengan admin (partial bersama `laporan/nilai-pak/_panel-justifikasi.blade.php`), hanya untuk bawahan non-SVP di departemennya. Belum dibuka admin → halaman kosong ramah.
- Server: `JustifikasiSvpController` (index/data/simpan); SVP hanya boleh menyimpan bawahan departemennya sendiri dan hanya saat tugas terbuka (selain itu 403). Validasi dipakai bersama lewat `PenyesuaianPakService`; `diubah_oleh` = NIK penyimpan.
- Tes: `JustifikasiSvpTest` (6). Suite: 174 lulus, 4 gagal lama. Dicek di Chrome (admin buka → login TP07207 → menu, kartu dashboard, halaman tampil).
- Migration `2026_12_11_120000_create_justifikasi_dibuka_table` sudah dijalankan di db_pak (backup `~/Downloads/backup-db_pak-sebelum-justifikasi-svp-*.sql`).

### Tambahan: Justifikasi SVP & VP oleh Direksi + kurva sebaran (11 Des 2026)

- **Pembagian peran:** staf dijustifikasi oleh **SVP** (hanya staf biasa di departemennya; SVP/VP/Pjs. VP tidak ikut daftar SVP). **SVP, VP, dan Pjs. VP dijustifikasi oleh Direksi** (akses atasan + jabatan "Direktur …": Direktur Utama, Operasi, Keuangan). AVP tetap dihitung staf.
- **Kelompok direksi:** semua SVP+VP perusahaan dalam satu panel, satu grafik A–D (per departemen hanya 2–5 orang, tidak mungkin merata). Aturan ±0,30 / langkah 0,05 / alasan wajib / klip 0–4 sama.
- **Akses:** admin klik tombol **Justifikasi SVP & VP** di Laporan PAK untuk membuka tugas (`justifikasi_dibuka.jenis='pimpinan'`, nik_svp='*'); admin bisa menutup. Setelah dibuka, 3 direktur dapat menu, kartu dashboard, dan notifikasi; halaman `/justifikasi/direksi`. SVP tidak bisa membuka halaman direksi (403) dan sebaliknya; SVP tidak bisa menyimpan nilai VP.
- **Kurva sebaran (read-only):** partial `_sebaran-kategori.blade.php` dengan pemilih cakupan **Seluruh perusahaan / per departemen**, grafik batang A–D (jumlah + persen, nilai akhir setelah penyesuaian). Tampil untuk **admin** (kartu di atas tabel Laporan PAK) dan **direksi** (di halaman direksi). SVP melihat sebaran departemennya sendiri di panelnya. Endpoint sebaran hanya direksi/admin (selain itu 403).
- Tes: `JustifikasiDireksiTest`, `SebaranKategoriDireksiTest`; suite 183 lulus, 4 gagal lama. Dicek di Chrome (admin buka, direktur simpan, SVP ke halaman direksi 403).
- Migration `2026_12_11_130000_*` dijalankan di db_pak (backup `~/Downloads/backup-db_pak-sebelum-justifikasi-direksi-*.sql`).

### Soft Comp: "Satu Level Jabatan" (11 Des 2026)

- Judul blok "Sesama SVP/VP" di halaman pilih penilai diganti **"Satu Level Jabatan (SVP, SPM, Staf Utama, lintas direktorat)"** (VP: "VP, Staf Madya").
- Jabatan setara dianggap satu level di `PilihanPenilaiSoftComp::levelPimpinan()`: **SVP = SPM = Staf Utama**, **VP = Staf Madya** (awalan Pj./Pjs. diabaikan, jadi "Pj. Staf Madya" ikut VP). AVP tetap sendiri. Respons `/penilaian-soft-comp/kandidat` punya field baru `label_setara`.
- Efek: Staf Utama/SPM kini mendapat kandidat sesama level seperti SVP, dan bisa dipilih oleh SVP (dan sebaliknya); Staf Madya setara VP. Aturan jatah (maks 3 pilihan, war 3 pemilih) tidak berubah.
- Tes: tes baru `test_jabatan_setara_dianggap_satu_level`, tes lama disesuaikan (Pj. Staf Madya sekarang level VP). Suite: 184 lulus, 4 gagal lama. Dicek di Chrome (akun Staf Utama dan SVP).

### Rapikan penilai: Staf Utama / SPM / Staf Madya setara (11 Des 2026)

- `softcomp:rapikan-penilai` Langkah 1a sebelumnya menghapus semua pilihan "lintas direktorat" yang tidak dilindungi. Sekarang pilihan lintas direktorat **sah bila keduanya satu level jabatan** (SVP = SPM = Staf Utama; VP = Staf Madya; AVP) memakai `PilihanPenilaiSoftComp::levelPimpinan()`. Staf biasa lintas direktorat tetap dihapus.
- Tes baru `test_pilihan_lintas_direktorat_sesama_level_setara_tidak_dihapus`; suite 185 lulus, 4 gagal lama.
- Dry-run pada data asli (backup `~/Downloads/backup-db_pak-sebelum-rapikan-setara-20261211_101840.sql`): 0 perubahan, 6 sesi dilindungi. Tidak dijalankan sungguhan karena tidak ada yang perlu diubah.
- Staf Utama (Guntur Sulistiawan, Yayang Aritonang, Suhendro, Wasit Aulawi) hanya punya wajib 1 (satu rekan di unitnya; atasannya direktur) dan SPM/Staf Madya Penagihan Piutang Macet w4–5. Ini struktural (unit kecil), bukan bug. Pilihan (maks 3) tetap dipilih sendiri lewat halaman Soft Comp.

### Isi otomatis pilihan Staf Utama / SPM / Staf Madya (11 Des 2026)

- Command baru `php artisan softcomp:isi-pilihan-setara {periode} {--dry-run}` (`IsiPilihanSetaraSoftComp`): untuk jabatan Staf Utama, SPM, Staf Madya (termasuk Pj./Pjs.) yang pilihannya belum penuh, isi sampai 3 pilihan. Utamakan sesama level lintas direktorat, lalu kandidat se-direktorat. Memakai `PilihanPenilaiSoftComp::pilih()` sehingga aturan war (maks 3 penilai masuk), maks 2 per departemen, dan maks 8 tugas tetap berlaku. Aman dijalankan ulang (tidak menambah bila sudah penuh).
- Dijalankan sungguhan pada db_pak periode 2026 (backup `~/Downloads/backup-db_pak-sebelum-isi-pilihan-setara-20261211_102045.sql`): 10 orang × 3 pilihan terisi.
- Tes: `test_isi_pilihan_setara_mengisi_tiga_pilihan_sesama_level_dan_tidak_mengisi_ulang`.

### Justifikasi: warna grafik + tugas selesai (11 Des 2026)

- Grafik batang A/B/C/D dibedakan gradasi hijau (A gelap → D terang), penanda "sebelum" tetap abu.
- Tugas justifikasi **selesai** begitu SVP (atau salah satu direktur untuk SVP & VP) menekan Simpan: kolom `selesai_at`/`selesai_oleh` di `justifikasi_dibuka` (migration `2026_12_11_140000_*`). Menu navbar, kartu dashboard, dan notifikasi hilang; halaman `/justifikasi` dan `/justifikasi/direksi` jadi **baca-saja** ("Justifikasi periode XXXX sudah dikirim (tanggal, oleh siapa)"); simpan ulang ditolak.
- Admin: panel menampilkan status selesai + tombol **Buka kembali** (`POST /laporan/nilai-pak/justifikasi/buka-kembali`) yang mereset selesai_at; tombol Buka biasa tidak mereset. Admin tetap bisa mengedit kapan saja.
- Tes: suite 187 lulus, 4 gagal lama. Chrome: menu ada (4) → simpan → hilang (0) → halaman read-only tanpa stepper/simpan → admin Buka kembali → muncul lagi.
- Migration dijalankan di db_pak (backup `~/Downloads/backup-db_pak-sebelum-justifikasi-selesai-*.sql`).

### Poin standar KPI Wajib (11 Des 2026)

Template Excel Punishment/Reward (baris 4 "Poin (%)") sekarang berisi poin standar per indikator (`KpiPunishmentRewardController::POIN_STANDAR`), tetap boleh diubah admin 0–10 di Excel; total bersih tetap dibatasi ±10%:

| Indikator | Jenis | Poin |
|---|---|---|
| Zero Indisipliner | Punishment | −2 |
| Zero Accident | Punishment | −1 |
| Compliance Commitment ("compliments" di catatan) | Punishment | −1 |
| Learning Effectiveness | Reward | +3 |
| Corporate Innovation Contribution | Reward | +2 |
| Performance Management Compliance | Reward/Punishment | +3 / −3 |
| Risk Management Compliance ("manajemen complement") | Reward/Punishment | +2 / −2 |

Petunjuk dan contoh di sheet kedua ikut diperbarui. Tes `ImportKpiWajibTest` disesuaikan (tes lama memakai poin seragam 2). Catatan: nama "compliments" dan "manajemen complement" di catatan awal dipetakan ke dua indikator Compliance di atas; perlu dikonfirmasi.

### Testing E2E lengkap di Chrome (11 Des 2026)

Dijalankan headed di Chrome pada klon terisolasi (`db_cek`, storage terpisah), aktor: karyawan Anno (TP12242), SVP SPI, Direktur Keuangan, 4 rater Soft Comp, admin.

| Tahap | Hasil | Cakupan utama |
|---|---|---|
| KPI (karyawan → atasan 1 → atasan 2 → admin) | 50/50 | isi KPI, revisi, upload capaian Q4 + evidence, approval berjenjang, semua menu per role |
| Soft Comp | 12/12 | war pilihan penilai, penilaian 5 rater, alur alternatif (batas pilihan, rater lintas level) |
| Hard Comp | 12/12 (setelah perbaikan) | jam khusus + validasi, admin tolak + catatan, ajukan ulang, setuju, ujian 2 tipe, jawaban tersimpan setelah reload |
| Nilai PAK + Justifikasi | 15/16 | Anno: KPI 83,8% + Soft 5,00 + Hard 1,00 = **3,25 (B)**; admin buka tugas → SVP isi (alasan wajib, clamp ±0,30) → tugas hilang & read-only → admin buka kembali → revisi; Direksi isi SVP/VP lintas departemen; hak akses; kurva sebaran |

**Bug ditemukan & diperbaiki:** `PermintaanWaktuHardController::ajukan()` error 500 saat karyawan mengajukan ulang jam khusus yang sudah ditolak (unique nik+tanggal) → sekarang `firstOrNew` + reset status menunggu. Tes: `PermintaanWaktuHardUlangTest`.

**Temuan belum diperbaiki:** Export PDF Laporan Nilai PAK untuk seluruh perusahaan gagal 500 (memory 128MB habis di dompdf). Excel normal. Saran: batasi PDF per departemen / naikkan `memory_limit` / chunk.

**Keterbatasan:** link "Lihat Evidence" 403 di server terisolasi (symlink `public/storage` menunjuk storage asli), bukan bug aplikasi.

### Satu Level Jabatan hanya se-direktorat (11 Des 2026)

Daftar "Satu Level Jabatan" (SVP=SPM=Staf Utama; VP=Staf Madya; AVP) tidak lagi lintas direktorat: kandidatnya hanya yang satu level **dan** se-direktorat (departemen lain). `PilihanPenilaiSoftComp::calonSesamaLevel()` dihapus, `cariTargetEligible()` hanya se-direktorat; `softcomp:rapikan-penilai` tidak lagi mengecualikan pilihan lintas direktorat (dihapus seperti pilihan lintas direktorat lainnya); judul di layar "satu direktorat". Pilihan penilai Soft Comp 2026 sebelumnya direset (67 slot, backup `~/Downloads/db_pak_sebelum_reset_pilihan_20261211_1521.sql`).

### Direksi tidak dinilai oleh staf (11 Des 2026)

Direktur (jabatan "Direktur …") hanya boleh dinilai sesama direksi di Soft Comp. `softcomp:generate-penilai` tidak menugaskan non-direksi menilai direksi; `PilihanPenilaiSoftComp::kandidatDasar()` menyembunyikan direksi dari kandidat pilihan non-direksi; `SimpanPenilaiSoftCompRequest` menolak penugasan manual staf → direksi. Data 2026 dibersihkan (3 baris direksi, slot non-direksi dicabut).

### Cek sebelum deploy (13 Des 2026)

- Draft capaian (belum dikirim) sebelumnya ikut terhitung di `KpiScoreCalculator::hitungTotalKaryawan()` (dipakai Dashboard dan Nilai PAK) karena `withoutGlobalScope('terkirim')`. Diperbaiki: draft tidak masuk skor. Tes `KpiUploadCapaianTest::test_draft_tidak_terlihat_oleh_skor_maupun_atasan` kini lulus.
- Tes lama diperbarui: `KpiIndividuValidasiTest` (frekuensi sekarang wajib) dan `ExampleTest` (beranda mengalihkan tamu ke login). Seluruh tes: 194 lulus, 0 gagal.
- Dibuat `laravel-pak/.env.production.example` (APP_ENV=production, APP_DEBUG=false, LOG_LEVEL=error, SESSION_SECURE_COOKIE=true) untuk jadi `.env` di hosting.
- `npm run build` diulang (public/build sebelumnya usang).
- Catatan: 235 dari 236 akun masih memakai password `password` (akan diganti setelah deploy). Akun `TEST001` (Test User) masih ada di db_pak.

---

## Update PPT Panduan Aplikasi (v2) — 2026-12-14

- File: `Panduan_Aplikasi_PAK_v2.pptx` (31 slide) + 3 video tutorial (`v1_karyawan.mp4`, `v2_atasan.mp4`, `v3_admin_justifikasi.mp4`), disimpan di `Downloads\Panduan_PAK_v2`. File lama `Panduan_Aplikasi_PAK_DRAFT.pptx` tidak diubah.
- Isi: pengantar, bab Karyawan, bab Atasan, bab Admin & Justifikasi (batas ±3,00), tiap langkah punya screenshot + panah bernomor; video disematkan di slide dan juga tersedia terpisah.
- Dibuat dari rekaman Chrome (Playwright) pada klon DB (`db_cek`, sudah di-drop); data asli tidak disentuh.
- Video Karyawan dimulai dari karyawan mengajukan KPI (isi form → Simpan → status "Menunggu Persetujuan").
- Catatan: screenshot/video memuat nama pegawai asli dari klon data; Hard Comp tanpa panah; KPI Wajib/template Excel hanya teks.

---

## Hard Comp: fitur "Jam Ujian Khusus" dihapus — 2026-12-14

Permintaan: tidak ada waktu ujian di luar jadwal, semua karyawan sudah terjadwal. Yang dihapus:
- Karyawan: kartu/modal "Ajukan Jam Khusus" di halaman ujian (`hard-comp/kerjakan`).
- Admin: menu & halaman "Permintaan Waktu Khusus", kartu "Permintaan Waktu Ujian" di dashboard, badge sidebar HardComp, item tugas pending.
- Backend: `PermintaanWaktuHardController`, `PermintaanWaktuHardAdminController`, model `PermintaanWaktuHard`, route `permintaan-waktu`, bypass jadwal di `SesiUjianHard::alasanTertutup()` (kini tanpa parameter `nik`), tes `PermintaanWaktuHardUlangTest`.
- Tabel `permintaan_waktu_hard` sengaja TIDAK di-drop (riwayat data aman; bisa dihapus lewat migrasi nanti).
- Ujian kini hanya bisa dikerjakan di jendela jadwal global (`Jadwal Ujian`). Tes: 192 lulus.

---

## Revisi PPT Panduan (v2) — 2026-12-14

- PPT tanpa video tersemat (28 slide); video terpisah hanya Karyawan (`v1_karyawan.mp4`) dan Atasan (`v2_atasan.mp4`). Tidak ada tutorial admin dan tidak ada video Justifikasi.
- Semua tangkapan layar & video memakai akun Roys Dwinugroho (TP19417) dan rantai atasannya: Atasan 1 Nurina Listya Manggiasih (TP15295), Atasan 2 Ahmad Agung Suhastyo (TP03195).
- Bagian Atasan dipisah: "Atasan 1 dan Atasan 2: apa bedanya?", bab Atasan 1 (approve target, menilai evidence, skor/kembalikan, Soft Comp satu level), bab Atasan 2 (persetujuan lanjutan target KPI & nilai Atasan 1).
- Tombol "Kirim Q4 ke Atasan" kini "Kirim ke Atasan"; fitur jam khusus Hard Comp sudah tidak ada di slide.
- Direkam pada salinan database (`db_cek`, sudah di-drop).

---

## Import KPI dari Excel "02. Formulir KPI Individu (1).xlsx" (Riset & Pengembangan) — 2026-12-14

- Dari 9 sheet, 8 karyawan sudah punya KPI di DB (dilewati). Hanya **Mas Fadil (TP16336)** yang belum punya KPI target (hanya 7 KPI Wajib).
- Format file = `--format=section` (kolom A–Q). Dengan `section-flat` kolom frekuensi terbaca "MAXIMIZE" dan semua KPI target terlewat (itu sebab sebelumnya hanya KPI Wajib yang masuk).
- Dimasukkan 8 KPI target (total bobot 100%) ke `db_pak`; 7 KPI Wajib yang sudah ada dipertahankan (no_urut digeser jadi 9–15). Backup: `Downloads\db_pak_backup_sebelum_import_masfadil_*.sql`.
- Sheet "Form Jabatan SVP ATM" tidak punya NIK di Excel (NIK TP07212 diisi manual, tidak diimpor karena sudah ada).

## Ganti KPI Agung Wicaksono (TP19418) ke sheet VP + export DB + demo tunnel — 2026-12-14

- **KPI Agung Wicaksono (Staf Muda Perencanaan & Pengembangan Produk)**: sebelumnya berisi KPI dari sheet "Form Jabatan AVP AWS" (total bobot target hanya 54%). Diganti dengan sheet **"Form Jabatan VP AWS"** (`02. Formulir KPI Individu (1).xlsx`) sesuai keputusan user: 22 baris (15 KPI target total bobot 100,00 + 7 KPI Wajib), status aktif, periode 2026. Total baris `kpi_individu` 3719 → 3721.
- Cara: import `--format=section --skip-sheet="Form Jabatan AVP AWS" --no-interaction` ke database sementara `db_imp` (klon `db_pak`, KPI Agung dihapus dulu), lalu `INSERT…SELECT` ke `db_pak` setelah menghapus 20 baris lama. Backup: `Downloads\db_pak_backup_sebelum_ganti_kpi_agung_20261214_1329.sql`. Tidak ada capaian/riwayat approval yang terkait. `db_imp` dihapus.
- Catatan: `kpi:import-excel` menanyakan konfirmasi "Lanjutkan import?"; kalau dijalankan non-interaktif WAJIB pakai `--no-interaction`, kalau tidak proses menggantung.
- Ke Riset perlu dikonfirmasi: jabatan di DB "Staf Muda" tetapi sheet berjudul "VP Pengembangan & Perijinan Produk" (KPI VP seperti Laba Bersih/EBITDA Margin dipakai untuk Staf Muda).
- **Export DB hosting terbaru**: `Downloads\db_pak_untuk_hosting_20261214.sql` + `.zip` (dibuat sebelum penggantian KPI Agung, jadi belum berisi perubahan ini — buat ulang bila perlu).
- **Demo tunnel**: `cloudflared tunnel --url http://127.0.0.1:8766` + server `artisan` terisolasi di klon `db_cek` (password akun lain diacak; hanya Roys TP19417, Nurina TP15295, Agung S. TP03195 yang `password`). Setelah demo: matikan tunnel/server 8766 dan `drop database db_cek`.

## Impor Produksi (dicek ulang), evidence demo Roys, audit v3, login NIK tidak peka huruf — 2026-12-14

- **File Produksi baru di Downloads**: `#CONTOH PENYUSUNAN FORMULIR KPI INDIVIDU_PRODUKSI (Revisi).xlsx` (30 sheet karyawan + "Candal Produksi" tanpa NIK, dilewati) dan `01. Formulir Cascading KPI (VAM) - Bag Produksi (Revisi) VP to Operator.xlsx` (tabel cascading, bukan formulir individu → tidak ada fitur impor, tidak diimpor).
  - Format yang benar: `--format=section-flat` (dengan `section` hanya KPI Wajib yang terbaca, bobot 0).
  - Dibandingkan ke `db_pak` via DB sementara `db_imp` (klon, sudah dihapus): ke-30 karyawan sudah punya KPI; nama/target/bobot/polaritas/frekuensi/kriteria skor/tipe identik. DB justru lebih lengkap (satuan 212 baris & kriteria penilaian 406 baris terisi, definisi/formula ada catatan tambahan). **Tidak ada penulisan ke `db_pak`.** Satu-satunya beda: formula 4 sub-KPI Achmad Sholeh (8a–8d) di Excel berisi teks "Threshold skor" yang sama dengan kriteria skor 1–4 di DB → tidak dimasukkan.
  - Total bobot 101 (bukan 100) di Excel-nya sendiri: Tova Anggi Kurnia, Dicky Agriawan Wicaksono, M. Febri Setiawan → konfirmasi ke Produksi.
  - Karyawan Departemen Produksi tanpa KPI (tidak ada di file): Mochammad Yusuf TP15300, Rizky Fitriansyah TP18394, Andana Caesarresa Ramadhan TP19424.
- **Demo (`db_cek`)**: evidence akun Roys (TP19417) diisi lewat UI dengan file dummy untuk 6 dari 8 KPI target (draft, Q4); "Efektivitas dan Efisiensi Biaya" dan "Laba Bersih" sengaja dikosongkan. Password akun lain di klon sempat diacak lalu dikembalikan = `db_pak` (semua `password`) atas permintaan user. `db_pak` tidak berubah.
- **Audit Excel v3**: `Downloads\Audit_KPI_Karyawan_2026_v3.xlsx` (script `audit_kpi.py`, read-only): Lengkap 33, inti kurang 150, hanya pelengkap kosong 24, tidak punya KPI 24; bobot ≠ 100: 21 karyawan.
- **Login NIK tidak peka huruf besar/kecil**: laporan "harus ketik `tp` kecil / ada yang bisa `TP` besar". Semua NIK di data huruf besar; kolom `users.nik` collation `utf8mb4_unicode_ci` (lokal tidak peka huruf), dugaan server yang dilaporkan peka huruf (collation berbeda) atau keyboard HP auto-kapital/spasi. Perbaikan di `Auth/LoginController::store`: `strtoupper(trim(nik))` sebelum validasi. Tes baru `tests/Feature/LoginNikTest.php` (4 variasi, lulus). **Perlu deploy ulang** ke server yang dilaporkan; penyebab pasti belum dipastikan (minta server & pesan error bila masih terjadi).

## Revisi/kembalikan capaian dari Atasan 2 langsung ke karyawan — 2026-12-14

- Sebelumnya: Atasan 2 menekan **Kembalikan** pada evidence capaian → status `menunggu_atasan_1` (balik ke Atasan 1 untuk menilai ulang). Sekarang → status **`dikembalikan`** (langsung ke karyawan, sama seperti kembalikan oleh Atasan 1). Catatan pengembalian, `dikembalikan_oleh`, dan riwayat approval (`tingkat=atasan_2`, `aksi=kembalikan`) tetap tercatat.
- Kode: `Admin/PenilaianCapaianApprovalController::kembalikanAtasan2`. Tes baru: `KpiApprovalTest::test_atasan2_kembalikan_capaian_langsung_ke_karyawan`. Full suite 194 lulus.
- Revisi **target KPI** dari Atasan 2 (`AtasanKpiApprovalController::revisiKpi`) sudah sejak awal langsung ke karyawan (status `revisi`) — tidak diubah.
- **Tidak diubah**: pengembalian oleh **Admin** (`kembalikanAdmin`) masih ke Atasan 1 (`menunggu_atasan_1`); ubah bila diminta.
- Demo: 3 evidence Roys yang dikembalikan Atasan 2 sebelum kode berubah (id capaian 172–174 di `db_cek`) status-nya diperbaiki manual ke `dikembalikan`. `db_pak` tidak disentuh. Perubahan belum di-commit.
- Ditunda (belum dikerjakan, diminta user "nanti aja"): kotak "Persentase capaian" yang selalu terlihat di form Upload Capaian (sebelum target/realisasi diisi). Perubahan sudah dibatalkan; tampilan sekarang tetap "Isi target dan realisasi untuk melihat capaian otomatis."

## Persentase evidence draft langsung tampil di bar KPI — 2026-12-14

- Permintaan: begitu evidence disimpan sebagai draft, persentasenya langsung terlihat (tidak menunggu dikirim ke atasan). Sebelumnya bar kuartal draft abu-abu bergaris tanpa angka karena `capaian` dari `KpiScoreCalculator` sengaja mengabaikan draft.
- Perbaikan: `KpiIndividuController::capaianDenganDraft()` menimpa entri kuartal yang kosong di `capaian` dengan `persentase_capaian` untuk status `draft` dan `dikembalikan` — dipakai di 3 respons (`data`, `show`, respons simpan capaian). **Hanya tampilan**: `achievement`, `kontribusi`, dan total skor tetap dari calculator (draft tidak ikut skor).
- KPI **Monthly** dilewati (persen kuartal = gabungan beberapa bulan).
- Tes baru: `KpiUploadCapaianTest::test_persen_draft_langsung_tampil_di_bar_tapi_tidak_masuk_skor`. Full suite 195 lulus. Belum diverifikasi di browser, belum di-commit.
- Terpisah/ditunda: kotak "Persentase capaian 0%" yang selalu terlihat di form upload (belum dikerjakan, sudah dibatalkan).

## Soft Comp: "Pilihan Lintas Departemen" — calon sedikit & tidak ada sesama level (untuk DIDISKUSIKAN) — 2026-12-14

Belum ada perubahan kode; dicatat sebagai bahan diskusi.

- **Cara kerja (`Services/PilihanPenilaiSoftComp`)**: jatah pilihan sendiri `JATAH=3`; satu orang maksimal dipilih 3 penilai (`MAKS_DIPILIH=3`); maksimal 2 pilihan dari departemen yang sama (`MAKS_PER_DEPARTEMEN=2`, dilonggarkan bila departemen lain habis); total tugas per penilai maks 8 (`MAKS_TUGAS`). Sisa jatah = `min(3 − sudah dipilih, 8 − sudah dinilai)` lalu dibatasi jumlah calon yang tersedia. Layar menampilkan 6 calon acak (`shuffle()->take(6)`, tombol "Acak Lagi"); calon sesama level jabatan (SVP/VP/AVP) ditampilkan terpisah dan tidak diacak.
- **Masalah 1 — "Acak Lagi" tidak berguna bila calon ≤ 6**: acak hanya mengocok daftar yang ada. Bila calon tinggal 3 dan jatah 3, penilai wajib memilih ketiganya; bila calon 2 jatah otomatis jadi 2.
- **Masalah 2 — tidak ada calon sesama level**: contoh **Ika Siswati (TP11225, Staf Madya SPI = level VP)**. Departemen SPI ada di Direktorat Utama (direktorat_id=1) yang hanya berisi 10 orang di 3 departemen (SPI, Diperbantukan PT Yasida Makmur Abadi, Direktorat Utama). Calon yang lolos hanya 3: Guntur Sulistiawan (TP03198, level SVP), Ganda Pradikta (TP17348), Yayang Aritonang (TP07204, level SVP); tidak ada VP/Staf Madya → daftar sesama level kosong. Bukan bug, akibat aturan "se-direktorat".
- **Opsi untuk dibahas**: (1) calon sesama level boleh dari direktorat lain bila di direktoratnya tidak ada; (2) sembunyikan tombol "Acak Lagi" bila calon ≤ 6; (3) biarkan apa adanya. Keputusan belum diambil.
- Catatan terkait: NIK "TP9925" yang ditanyakan user tidak ditemukan di `db_pak` (format NIK TP + 5 angka); SPI berisi 6 orang (SVP Erfan Sucahyo Lukito NIK 2115300, Didik Sudaryono, Ika Siswati, Anno Silaga Al Muharam, Pudika Argiyansari, Mufidatul Faridah Hanun).

---

## Lengkapi bobot KPI 6 karyawan Riset (15 Des 2026) + cek Rizki Andriyan

### Masalah
Enam karyawan belum berbobot 100 di `db_pak` (KPI Wajib berbobot 0 tidak dihitung): Denny Mochamad Taufik (TP14264) 2, Wafiqul Widad (TP19444) 10, Loita Datu Nindita (TP18373) 13, Itiyah (TP16328) 37, Heri Hendro Satriyo (TP15310) 89, Gema Sekar Pertiwi (TP19403) 98.

### Penyebab
- Isi DB masih versi Excel lama. Pada versi terbaru, baris Teknis Individu Denny, Wafiqul, dan Loita belum masuk. Heri dan Gema berbeda bobot dan KPI-nya.
- Itiyah: sheet "Pelaksana Itiyah" di `02 Formulir KPI Individu Bag. Riset & Daltas (081026).xlsx` awalnya hanya 7 KPI dengan total 37. User memperbarui Excel-nya (15 Des 07:28) dan jumlahnya menjadi 100 (3, 3, 1, 2, 31, 30, 30).

### Yang dilakukan
- Backup: `Downloads\db_pak_backup_sebelum_ganti_kpi_6_orang_riset_20261215.sql`.
- Sumber: `02. Formulir KPI Individu (1).xlsx` (sheet SPV LDN, SPV GSP, SPV HHS, Pelaksana DMT, Pelaksana WDD; format `--format=section`) dan file Riset & Daltas (Itiyah; format `--format=section-flat`).
- Import dijalankan di database sementara `db_imp` (salinan `db_pak`, KPI keenam orang dikosongkan, `--no-interaction`). Hasilnya dipindah ke `db_pak` dalam satu transaksi (hapus KPI lama, insert dari `db_imp`), lalu `db_imp` di-drop.
- Tidak ada capaian atau evidence yang terkait, jadi tidak ada data kerja yang hilang.
- `kpi_individu`: 3721 → 3744 baris (69 baris lama diganti 92 baris baru). Total bobot keenamnya sekarang tepat 100.

### Catatan
- Importer salah membaca baris "SUB TOTAL KPI" milik Heri sebagai KPI bobot 100 (total jadi 200). Baris itu dihapus manual.
- Sheet Itiyah tidak punya blok KPI Wajib. 7 baris KPI Wajib disalin dari template standar (diambil dari Wafiqul).
- Frekuensi KPI 5c Itiyah di Excel "Semester" → diset `Semesteran`. "Bulanan" tetap dipetakan ke `Quarterly` sesuai aturan import.
- Gema hanya punya 6 KPI Wajib karena sheet Excel-nya melewati nomor 6 (Risk Management Compliance). Tidak ditambah sendiri.
- File ekspor `db_pak_untuk_hosting_20261214.sql` sudah ketinggalan (dibuat sebelum perubahan Agung dan keenam orang ini). Buat ulang sebelum deploy.

### Rizki Andriyan (TP18368): ikut KPI Pengembangan Komersial
- Sudah sesuai. KPI Rantai Pasok (Pengadaan) miliknya sudah dihapus pada 9 Des; di `db_pak` hanya ada 13 baris KPI Penjualan Pengembangan (6 KPI + 7 Wajib, total bobot 100). Tidak ada sisa KPI Rantai Pasok.
- Atasan 1 di `atasan_karyawan`: Muammar As'adi (Departemen Komersial).
- Yang masih berbeda: kolom `users.departemen` dan jabatan Rizki masih "Departemen Rantai Pasok" / "Pelaksana Satu Perencanaan Pengendalian Pengadaan (Pengembangan)". Karyawan Pengembangan lain di Komersial sudah berdepartemen Komersial. Belum diubah, menunggu keputusan.

### Rizki Andriyan (TP18368) dipindah ke Departemen Komersial (15 Des 2026)
- Sesuai Excel Penjualan Komersial (sheet "M. Rizki Andriyan(Pengembangan)", jabatan/unit kerja "PPD Wilayah Purbalingga & Pemalang"). Di `users`: `departemen` = "Departemen Komersial", `iddep` = 6, `departemen_id` = 6 (sebelumnya Rantai Pasok / 8). Backup: `Downloads\db_pak_backup_sebelum_pindah_departemen_rizki_20261215.sql`.
- Kolom `jabatan` dan `jabatan_id` (121) **tidak diubah**. Master `jabatan` terikat ke departemen, dan jabatan 121 milik Rantai Pasok, jadi `jabatan_id` kini tidak sejalan dengan departemennya. Perlu jabatan baru di master Komersial bila ingin rapi.
- Dampak Soft Comp 2026 (`penilai_soft_comp`): Rizki tercatat sebagai penilai 4 orang, dan daftar penilainya sendiri 1 baris. Pasangan lama memakai departemen Rantai Pasok, jadi belum otomatis disesuaikan. Bisa dirapikan dengan `php artisan softcomp:rapikan-penilai 2026` bila diminta.
- **Jabatan PPD (15 Des 2026):** ditambah di master `jabatan` (id 178, Komersial, urutan 8 = level Pelaksana Satu seperti sebelumnya): "Pelaksana Satu PPD Wilayah Purbalingga & Pemalang". `users` TP18368: `jabatan` = "Pelaksana Satu PPD Wilayah Purbalingga & Pemalang (Pengembangan)", `jabatan_id` = 178. Backup: `Downloads\db_pak_backup_sebelum_jabatan_ppd_rizki_20261215.sql`. Nama "PPD" mengikuti tulisan di Excel (kepanjangannya belum diketahui); awalan level dan akhiran "(Pengembangan)" mengikuti pola jabatan lain.
- **Dry-run `softcomp:rapikan-penilai 2026` di salinan DB (belum diterapkan):** 9 pasangan dihapus (semua lintas direktorat), 18 wajib ditambah (6 lewat tukar pasangan), 14 baris `penilai_soft_comp` berubah. Untuk Rizki: pola w0/p4 → w5/p0; 4 penilai lama Rantai Pasok dihapus (Dhimas Agustian Prasetyo, Haryanto S.T.P, Febri Dwi Laksono, Dian Eka Prasetya), 5 penilai Komersial ditambah (Robby Ariesta Bram, Sulistiyo Wahyudi, Suryo Hari Bowo, Tomi Putrawijaya, Wajiran). 13 orang tetap < 5 wajib karena departemen kecil atau slot penuh.
- **`softcomp:rapikan-penilai 2026` DITERAPKAN di `db_pak` (15 Des 2026)** setelah dry-run: hasilnya sama dengan dry-run (9 pasangan dihapus, 18 wajib ditambah, 14 baris berubah, 1 transaksi). Rizki kini w5/p0 dengan 5 penilai Komersial. Backup: `Downloads\db_pak_backup_sebelum_rapikan_penilai_20261215.sql`.
- **Jabatan PPD Syarif Abdullah (TP15282) (15 Des 2026):** di Excel Penjualan Komersial sheet "Syarif Abdullah (Pengembangan)" jabatannya "PPD Wilayah Grobogan" (sebelumnya di sistem "Staf Pemula Pengendalian Piutang (Pengembangan)"). Ditambah ke master `jabatan` (Komersial, urutan 7 = level Staf Pemula): "Staf Pemula PPD Wilayah Grobogan"; `users.jabatan` = "Staf Pemula PPD Wilayah Grobogan (Pengembangan)". Backup: `Downloads\db_pak_backup_sebelum_jabatan_ppd_syarif_20261215.sql`.
- Sheet "(Pengembangan)" di Excel yang sama memuat 17 karyawan lain beserta wilayah PPD-nya; belum disamakan di sistem.

---

## KPI dengan target 0 (mis. 0 kecelakaan): cara isi dan cara hitung (15 Des 2026, penjelasan, tanpa perubahan kode)

### Cara mengisi di tab "Target Kinerja" → "+ Tambah KPI Baru"
- **Polaritas: Minimize** (makin rendah makin baik). Ini yang membuat target 0 dianggap sasaran.
- **Target:** `0`, `Nihil`, atau teks yang diawali Nihil/Nol/Zero (kolom target teks bebas, maks. 255 karakter).
- **Satuan:** mis. `Kejadian` (sudah ada di saran). Bobot dan frekuensi diisi seperti KPI biasa.
- Saat upload capaian per kuartal: Target kuartal = 0, Realisasi = jumlah kejadian.

### Rumus (`KpiIndividu::hitungPersentaseRealisasi()`, kembarannya di JS `hitungPersentaseRealisasiJs` di `kpi/index.blade.php`, harus disinkronkan)
- Target 0 dan "nol adalah tujuan" (polaritas Minimize atau teks target diawali Nihil/Nol/Zero): realisasi 0 → **100%**, realisasi > 0 → **0%**.
- Target 0 dan bukan tujuan (polaritas Maximize tanpa teks Nihil/Nol/Zero): realisasi > 0 → 100%, selain itu → null ("tidak ada target", tidak dihitung). **Ini jebakan**: bila polaritas dibiarkan Maximize, hasilnya terbalik.
- Minimize target tidak nol: realisasi ≤ target → 100%, selain itu target/realisasi × 100. Batas atas 999,99.
- Persen → skor: ≤25 → 1, ≤50 → 2, ≤75 → 3, selain itu 4 (`skorDariPersentase` / `bucketDariPersentase`).

### Catatan
- "Zero Accident" adalah KPI Wajib (Kepemimpinan, bobot 0) dan dinilai terpisah lewat Punishment/Reward oleh admin, bukan lewat rumus ini.
- Belum diuji langsung di aplikasi (demo Roys); jawaban berdasarkan kode.

---

## Soft Comp: SVP/VP (dan setara) boleh memilih sesama level lintas direktorat (15 Des 2026)

### Latar belakang
Laporan dari PT Yasida Makmur Abadi: pilihan/acakan penilai Soft Comp mereka terbatas. Penyebabnya aturan "pilihan lintas departemen hanya se-direktorat", sementara jumlah SVP/VP per direktorat sangat sedikit (kasus Ika Siswati: 0 calon sesama level). Lihat catatan sebelumnya "Soft Comp: 'Pilihan Lintas Departemen' — calon sedikit & tidak ada sesama level".

### Aturan baru
- Penilai berlevel **SVP** atau **VP** (termasuk setara: SVP = SPM = Staf Utama; VP = Staf Madya; Pj./Pjs. diabaikan) boleh memilih semua pegawai aktif **sesama level** di direktorat mana pun (SVP ↔ SVP-setara, VP ↔ VP-setara). Calon se-direktorat tetap berlaku seperti biasa.
- **AVP, staf, dan pelaksana tidak berubah** (tetap se-direktorat). SVP tidak bisa memilih VP lintas direktorat dan sebaliknya.
- Aturan lain tetap: bukan departemen sendiri, bukan bawahan, bukan admin, direksi hanya dinilai sesama direksi, maks 2 per departemen, jatah 3, maks 3 penilai masuk per orang, maks 8 tugas.

### Perubahan kode
- `app/Services/PilihanPenilaiSoftComp.php`: `seDirektorat()` kini menambahkan `orWhereIn(nik, sesama level)` untuk penilai SVP/VP (juga menangani penilai tanpa direktorat). `pilih()` ikut berubah karena memakai `seDirektorat()`. Docblok diperbarui.
- `app/Console/Commands/RapikanPenilaiSoftComp.php`: closure `$isSameDirektorat` menganggap sah pasangan penilai-target yang keduanya SVP atau VP dengan level sama, sehingga `softcomp:rapikan-penilai` tidak lagi menghapusnya sebagai "lintas direktorat".
- `resources/views/penilaian-soft-comp/index.blade.php`: label blok sesama level menjadi "(SVP, semua direktorat)" untuk SVP/VP, "satu direktorat" untuk AVP.
- `softcomp:isi-pilihan-setara` otomatis ikut (memakai `PilihanPenilaiSoftComp`), jadi bisa mengisi sesama level lintas direktorat; belum dijalankan di `db_pak`.
- Tes: dua tes lama yang menegaskan aturan lama diubah (`PilihanPenilaiSoftCompTest`, `RapikanPenilaiSoftCompTest`); ditambah tes SVP lintas direktorat, VP tanpa calon se-direktorat, AVP tetap dibatasi, dan rapikan tidak menghapus pasangan VP lintas direktorat. Seluruh suite: **198 lulus**.

### Dampak data (hitung read-only di `db_pak`, belum ada data diubah)
- Jumlah level: SVP-setara 12, VP-setara 21, AVP 2.
- Ika Siswati (VP-setara, SPI): calon sesama level 0 → 19. Guntur Sulistiawan (Staf Utama Yasida, setara SVP): 11 calon sesama level. Yayang Aritonang: 11. Ganda Pradikta (Staf Pemula) tidak berubah karena bukan SVP/VP.
- Catatan: koding lewat `agy` tidak bisa dijalankan headless (izin menulis file ditolak; opsi `--dangerously-skip-permissions` diblokir), jadi perubahan dikerjakan langsung.

### Dry-run `softcomp:isi-pilihan-setara 2026` (15 Des 2026, belum diterapkan di `db_pak`)
- Dry-run asli hanya menampilkan "Butuh": 10 orang (Staf Madya/Staf Utama/SPM, aktif non-admin) masing-masing butuh 3 pilihan. Didik Sudaryono, Dodik Eko Haryanto, Edy Kiswantara (Pj.), Guntur Sulistiawan, Ika Siswati, Netti Yuniatiningrum, Suhendro, Suryo Hari Bowo, Wasit Aulawi, Yayang Aritonang.
- Untuk melihat siapa yang terpilih, perintah dijalankan sungguhan di salinan sementara `db_imp` (sudah di-drop): semua 10 orang terisi 3/3 dengan sesama level lintas direktorat. Contoh Ika Siswati: Haryanto S.T.P, Tomi Putrawijaya, Teguh Apriyanto. Pemilihan diacak, jadi hasil di `db_pak` akan berbeda.
- Command ini hanya menjangkau jabatan berawalan Staf Utama / SPM / Staf Madya (regex di `IsiPilihanSetaraSoftComp`); jabatan berawalan "SVP"/"VP" tidak ikut diisi otomatis.
- **DITERAPKAN di `db_pak` (15 Des 2026):** `softcomp:isi-pilihan-setara 2026` mengisi 3/3 pilihan sesama level lintas direktorat untuk 10 orang di atas (acak). Backup: `Downloads\db_pak_backup_sebelum_isi_pilihan_setara_20261215.sql`.

---

## Pop up pengumuman batas akhir demo sistem (15 Des 2026)

- Isi (teks sementara; judul "Batas Akhir Demo Sistem"): "Penilaian demo sistem akan ditutup hari ini, Selasa 15 Desember 2026 pukul 23.59 WIB." Pengumuman resminya dibagikan lewat DOF.
- File: komponen baru `resources/views/components/pengumuman-penilaian.blade.php`, di-include di `resources/views/layouts/app.blade.php` (di dalam `@auth`, sesudah `info-popup`). Tampil untuk semua pengguna yang login.
- Perilaku: muncul otomatis saat halaman dibuka, sekali per sesi browser (`sessionStorage` kunci `pengumumanPenilaian20261215`); ditutup dengan tombol "Mengerti" atau Esc. Setelah **15 Des 2026 23:59:59 WIB** komponen tidak dirender lagi (batas ditulis eksplisit zona `Asia/Jakarta` karena zona aplikasi UTC).
- Memakai kelas CSS yang sudah ada di build (`z-[60]`, `bg-amber-100`), jadi tidak perlu `npm run build`.
- Tes: `tests/Feature/PengumumanPenilaianTest.php` (tampil pukul 23.58 WIB, hilang pukul 00.00.01 16 Des). Uji Chrome headed di server demo (`db_cek`, bukan `db_pak`): muncul setelah login, hilang setelah "Mengerti", tidak muncul lagi di halaman lain pada sesi yang sama. Screenshot: `Downloads\pengumuman_penilaian_popup_20261215.png`.
- Sesudah tanggal itu komponen dan baris `@include`-nya boleh dihapus; sebelum itu perlu deploy ulang agar pop up tampil di hosting.

---

## Penutupan sistem terjadwal lewat Setting (demo tunnel dikunci, 15 Des 2026)

### Tujuan
Demo di tunnel akan dimigrasi ke server perusahaan. Setelah jam 12 malam (00.00 WIB, 16 Des 2026) semua akun non-admin yang login langsung diblokir dengan halaman "Demo sistem ditutup".

### Cara kerja
- Diatur di **Setting admin → kartu "Penutupan Sistem"**: waktu tutup (WIB, `datetime-local`) + keterangan opsional. Disimpan di tabel `settings` (`sistem_ditutup_pada`, `sistem_ditutup_pesan`). Waktu dikosongkan lalu disimpan = sistem dibuka kembali. **Default tidak ada pengaturan = tidak pernah ditutup**, jadi aman ikut ter-deploy ke server perusahaan.
- `app/Http/Middleware/TutupSistem.php` (dipasang di grup `web` pada `bootstrap/app.php`): setelah waktunya lewat, pengguna non-admin yang login di-logout dan dijawab HTTP 503 dengan view `sistem-ditutup.blade.php` (request JSON dijawab 503 + pesan). Halaman login tetap bisa dibuka; **admin tidak dikunci** supaya bisa membuka kembali lewat Setting. Waktu ditafsirkan sebagai WIB.
- Rute: `POST master-data/setting/penutupan` (`SettingController::simpanPenutupan`). View `sistem-ditutup` memakai gaya sendiri (tanpa Vite/Tailwind), jadi tetap rapi tanpa build.
- Tes: `tests/Feature/TutupSistemTest.php` (6 tes: tanpa pengaturan, sebelum/sesudah waktu, JSON, admin dan login tidak terkunci, simpan/kosongkan setting). Seluruh suite: **205 lulus**.
- Uji Chrome headed di salinan database lokal (bukan demo yang hidup): Roys diblokir ("Demo sistem ditutup"), membuka halaman lain mengarah ke login, halaman login tetap terbuka, admin tetap bisa membuka Setting dan melihat kartu Penutupan Sistem. Screenshot: `Downloads\demo_sistem_ditutup_20261215.png`, `Downloads\setting_penutupan_sistem_20261215.png`.

### Data yang dipasang
- Hanya di `db_cek` (demo tunnel): `sistem_ditutup_pada` = 2026-12-16T00:00, `sistem_ditutup_pesan` = "Sistem sedang dimigrasikan ke server perusahaan." `db_pak` tidak diubah.
- Untuk membuka lagi: login sebagai admin (ADMIN01) → Setting → kosongkan waktu → Simpan Penutupan.

### Catatan
- Judul pop up pengumuman diganti dari "Batas Akhir Penilaian" menjadi "Batas Akhir Demo Sistem" (komponen `pengumuman-penilaian`, tesnya ikut disesuaikan).
- Setelah demo selesai: hentikan tunnel dan server 8766, lalu `drop database db_cek`.

---

## Ringkasan 15 Des 2026: yang menunggu deploy / tindak lanjut

### Kode baru (belum di-commit, belum di-deploy ke server lain)
- Login NIK tidak peka huruf besar/kecil; Atasan 2 "Kembalikan" capaian langsung ke karyawan; persen evidence draft tampil di bar KPI.
- Soft Comp: SVP/VP (dan setara) boleh memilih sesama level lintas direktorat.
- Pop up pengumuman "Batas Akhir Demo Sistem" (hilang otomatis setelah 15 Des 2026 23.59 WIB) dan Penutupan Sistem terjadwal lewat Setting.
- Seluruh suite tes: 205 lulus.

### Data `db_pak` yang berubah hari ini (semua ada backup di Downloads)
- KPI Agung Wicaksono (sheet VP), KPI 6 karyawan Riset (bobot 100), departemen dan jabatan PPD Rizki Andriyan, jabatan PPD Syarif Abdullah, rapikan penilai Soft Comp, isi pilihan setara Soft Comp.
- `Downloads\db_pak_untuk_hosting_20261214.sql` **sudah ketinggalan**; buat ulang sebelum dipakai untuk server perusahaan.

### Masih terbuka
- Jabatan PPD 17 karyawan Pengembangan lain di Excel Penjualan Komersial belum disamakan (menunggu keputusan).
- Itiyah dan KPI Wajib Gema (tanpa nomor 6) mengikuti Excel; konfirmasi ke Riset bila perlu.
- Demo tunnel: hentikan tunnel dan server 8766, lalu `drop database db_cek` setelah selesai.
- 235 akun masih berpassword `password`; ganti setelah deploy.

---

## Satuan Kejadian/Hari: makin kecil makin baik (15 Des 2026)

### Aturan
- Bila satuan efektif realisasi (`satuan_realisasi`, atau `satuan` master bila kosong; lihat `KpiIndividu::satuanSaran()`) adalah **Kejadian** atau **Hari**, persentase capaian dihitung seperti Minimize walau polaritas KPI-nya Maximize: realisasi ≤ target = **100%**; di atas target turun = target / realisasi × 100. Contoh target 4 hari: realisasi 2 → 100%, realisasi 8 → 50%; target 4 kejadian, realisasi 5 → 80%; target 0 kejadian: 0 → 100%, ≥1 → 0%.
- Yang menentukan adalah **satuan yang dipilih karyawan** di form upload capaian (target kuartal diisi sendiri oleh karyawan), bukan teks target KPI induk (boleh tetap "95%").
- **Perhatian data**: di `db_pak` ada 11 KPI bersatuan master "Kejadian" tetapi bertarget "100%" (polaritas Maximize; Sekretaris/Hukum, mis. TP19454 dan TP11227) yang kemungkinan salah satuan. Form akan mengisi otomatis satuan "Kejadian" sehingga hitungannya terbalik sampai karyawan mengganti satuan menjadi %. Perlu diputuskan apakah satuan master 11 KPI itu diperbaiki menjadi %.
- Satuan lain (Ton, Kali, %, dll.) tidak berubah.

### Kode
- `KpiIndividu::polaritasHitung()` (baru), dipakai di `KpiIndividuController` (saat simpan capaian), `KpiScoreCalculator` (hitung gabungan + keluaran `polaritas` untuk teks rumus). Kembaran JS: `polaritasUntukHitungJs()` di `kpi/index.blade.php` (persen langsung di form memakai satuan yang sedang dipilih). Keduanya ditandai "SINKRONKAN".
- Tes: `RealisasiCapaianTest::test_satuan_hari_dan_kejadian_makin_kecil_makin_baik_walau_polaritas_maximize`. Seluruh suite lulus.
- Capaian di `db_pak` masih 0 baris (`kpi_capaian_kuartal`), jadi tidak ada angka lama yang perlu dihitung ulang.

### Tambahan (15 Des 2026): "Total akumulasi" di kartu KPI ikut aturan
- Bar triwulan sudah 100% tetapi teks "Total akumulasi" masih 50% ("Realisasi 2 Hari dari target setahun 4 hari") karena `pakTotalAkumulasi` (`public/js/error-helper.js`) membaca polaritas asli. Kini membaca `polaritas_hitung` (efektif) yang dikirim `KpiIndividu::dataAkumulasi()` dan payload `KpiIndividuController`; label "Polaritas" di detail KPI tetap menampilkan polaritas asli.
- Tes `RealisasiCapaianTest` ikut memeriksa `polaritas_hitung`. Seluruh suite lulus.
- Rekaman demo untuk atasan: `Downloads\Demo_Satuan_Hari_Kejadian_20261215.mp4` (±44 detik) dan screenshot `Downloads\demo_satuan_hari_kejadian_20261215.png`. Dibuat di akun demo Roys pada **salinan** `db_cek` (database `db_rekam`, server lokal 8767, sudah dihapus); satu KPI contoh pada salinan itu diganti menjadi "Ketepatan Waktu Penyelesaian Laporan", target "4 hari", satuan "Hari". Demo yang hidup (`db_cek`) tidak diubah.
- Hasil di layar: Hari target 4: realisasi 2 → 100%, 4 → 100%, 6 → 66,67%, 8 → 50%; Kejadian target 0: realisasi 0 → 100%, 1 → 0%; simpan dengan evidence → bar TW 100% dan Total akumulasi 100%.

### Catatan (15 Des 2026): label "TW 4" → "Tahunan" untuk 2026 + KPI satuan Kejadian/Hari (ditunda)
- Selama periode aktif ≤ `app.tahun_hanya_q4` (2026) label "TW 4" tampil "Tahunan": `Setting::hanyaQ4()` dipakai layout (`window.PAK_HANYA_Q4` → `pakNamaKuartal`), dashboard, dropdown upload capaian, dropdown Setting, dan keterangan form KPI. Pesan error "hanya diisi pada TW 4" jadi "hanya diisi sekali (Tahunan)". Kata "triwulan" polos belum diubah. Seluruh suite lulus (206).
- **Ditunda (dipikir nanti):** 11 KPI di `db_pak` bersatuan "Kejadian" tetapi target "100%" (Maximize): id 2621–2624 (TP11227), 3482–3488 (TP19454). Dengan aturan baru (Kejadian = makin kecil makin baik) realisasi 90 dari target 100 akan terhitung 100%, bukan 90%. Opsi perbaikan: ubah satuan master ke "%" (backup dulu). Belum dilakukan.
- Data saat ini di `db_pak`, satuan Kejadian: 20 KPI / 7 karyawan (4 Minimize "Nihil", 5 "Nol/Nihil Kejadian" Maximize, 11 target 100%). Satuan Hari: belum ada di master (hanya muncul kalau karyawan memilihnya di form upload).

### Impor revisi KPI dari Drive "DRAFT KPI UNIT 2026" (16 Des 2026)
- Sumber: 8 zip yang diunduh 16 Des (folder per departemen; Staf Direktorat tidak ikut terunduh). 17 file formulir KPI individu diimpor ke DB klon `db_imp` dengan `kpi:import-excel` (format: section / section-flat / flat sesuai file), lalu dibandingkan baris per baris dengan `db_pak`.
- **Perbaikan importer:** baris yang disembunyikan di Excel kini dilewati (`KpiExcelParser::parseSheet`, `getRowDimension()->getVisible()`). Penyebab bobot 149–151% di 5 karyawan Rantai Pasok Inbound: blok "Pengadaan" disembunyikan di Excel tetapi terbaca importer. Tes `ImportKpiExcelTest::test_baris_yang_disembunyikan_di_excel_tidak_diimpor`.
- Sheet "Fensian (Pengembangan)" di file Penjualan salah NIK (TP16335 milik Moh Sohib) → `--nik-override="Fensian (Pengembangan)=TP09216"`; NIK salah ketik David M (TP19434), Tiwit (TP15294), Zulpan (TP16334), Adriani (TP16333) juga di-override.
- **Diterapkan ke `db_pak`** (backup `Downloads\db_pak_backup_sebelum_impor_revisi_kpi_20261216.sql`): 9 karyawan baru, 63 karyawan berubah, + Iwan Tirta (atas permintaan). Total 731 baris diperbarui (kolom struktur: no_urut, induk, sub, tipe, target, bobot, polaritas, frekuensi, cascade), 241 ditambah, 405 dihapus. Kolom satuan/kriteria/data konsolidasi/definisi/formulasi baris lama dipertahankan (importer tidak membacanya). 127 karyawan sudah identik, tidak disentuh.
- Anomali: Iwan Tirta 80% (kurang 20% di Excel sumber; sebelumnya di `db_pak` 100%). Ditahan: Iis Ernawati TP14272 (80%), Heri TP15310 dan Agung TP19418 (data lama `db_pak` sudah benar).
- Tidak terbaca: Sri Winarni, Kharis Haryono, Rahma, Rizky, Ayu, Laila (NIK kosong), Erfan (NIK T2115300 tidak ada), sheet template kosong (Rizal, Wendi, Farda, Fahmi, Ridho, Nopal, Yudit, dll.).
- Sudah ada sebelumnya di `db_pak`, bobot ≠ 100: TP19454 (99), TP18362/TP13259/TP18363/TP16319 (130), TP18382 (128), TP19441 (140), TP14265 (95,98).
- Laporan: `Downloads\Hasil_Impor_KPI_Revisi_ke_db_pak_20261216.txt`.

### Penggantian KPI 7 karyawan Produksi (Perbaikan & Pemeliharaan, Enjiniring, Inspeksi Teknik) (16 Des 2026)
- Dari `KPI Individu HAR dan K3LH 2026 (FIX) (15 DES 2026) buat SDM.xls`. Sheet Rizal, Wendi, Farda, Fahmi, Ridho, Nopal, Yudit tidak diisi nama/NIK di bagian atas, sehingga importer melewatinya ("NIK kosong"), padahal KPI-nya lengkap 13 baris dan bobot 100%. Dipakai `--nik-override`: Rizal=TP14265, Wendi=TP18362, Farda=TP13259, Fahmi=TP18382, Ridho=TP19441 (Ridlaly Mukhlis), Nopal=TP18363 (Nauval Anabani), Yudit=TP16319 (Youddieth) — pencocokan terakhir dikonfirmasi user.
- Diterapkan ke `db_pak` (backup `Downloads\db_pak_backup_sebelum_ganti_kpi_7_produksi_20261216.sql`): 83 baris diperbarui, 8 ditambah, 76 dihapus. Bobot sebelumnya 95,98–140%, sekarang semuanya 100%.
- Koreksi laporan sebelumnya: sheet itu bukan "kosong"; yang kosong hanya baris Nama/NIK.

### Koreksi Dyah Ayu TP19454 (16 Des 2026)
- Sheet AYU di `form KPI Bagian Hukum dan Tata Kelola - Rev Final (1).xlsx` ternyata 100% (laporan sebelumnya salah hitung 99). Angka 99% di `db_pak` berasal dari data lama. Sheet gagal terbaca karena NIK di sel lain → `--nik-override="AYU=TP19454"` (format section-flat). 17 baris diperbarui (bobot), backup `Downloads\db_pak_backup_sebelum_ganti_kpi_dyah_ayu_20261216.sql`.
- Rahma (TP11227), Rizky (TP16341), Laila (TP18366), Sri Winarni (TP12235), Erfan (2115300) sudah 100% di `db_pak`, tidak perlu diubah.
- Sekarang hanya Iwan Tirta (80%, kurang di Excel) dan Iis Ernawati (ditahan) yang bobotnya tidak 100%.

### Ringkasan 16 Des 2026: status impor revisi KPI & tindak lanjut
- **Sudah masuk `db_pak`:** 9 karyawan baru, 63 karyawan berubah, Iwan Tirta, 7 karyawan Produksi (sheet tanpa NIK), Dyah Ayu. Semua backup ada di `Downloads\db_pak_backup_sebelum_*_20261216.sql` (impor revisi, 7 Produksi, Dyah Ayu).
- **Masih belum 100%:** Iwan Tirta TP12237 (80%, di `db_pak` sebelumnya 100%; sheet "Iwan Tirta" di `KPI Individu HAR dan K3LH 2026 (FIX) (15 DES 2026) buat SDM.xls` — user akan cek apakah memang kurang 20% atau terbaca tidak lengkap). Iis Ernawati TP14272 ditahan, belum ada di `db_pak` (80%; sheet "Iis Ernawati" di `Reviw Roys_02 Pemasaran Produk & Pengelolaan Pelanggan … REV2.xlsx`).
- **Dipertahankan (data lama `db_pak` sudah benar):** Heri TP15310 dan Agung TP19418.
- **Belum dikerjakan:** file Staf Direktorat (Tim Verifikasi Barang Trading) belum terunduh; 11 KPI satuan "Kejadian" bertarget 100% (ditunda); KPI baru hasil impor belum punya satuan/kriteria/data konsolidasi; perubahan belum di-deploy ke server dan belum di-commit.
- **Pelajaran importer:** (1) baris tersembunyi kini dilewati; (2) sheet yang NIK-nya tidak terbaca dilaporkan "NIK kosong" padahal KPI-nya ada, perlu dicek manual lalu `--nik-override`; (3) importer tidak membaca satuan, kriteria penilaian, data konsolidasi, sehingga penggantian dilakukan per kolom struktur saja.

### Sheet tanpa NIK yang akhirnya dimasukkan (16 Des 2026)
- Dicek 6 sheet yang tadinya "NIK kosong": Sri Winarni (sheet "VP-Staf Madya (Daan)", TP12235), Rahma (TP11227), Rizky (TP16341), Laila (TP18366) diterapkan ke `db_pak` mengikuti Excel (`--nik-override`): 59 baris diperbarui, 15 ditambah, 19 dihapus, semuanya 100%. Backup `Downloads\db_pak_backup_sebelum_ganti_kpi_4_hukum_daan_20261216.sql`. Erfan (2115300) sudah identik.
- **Kharis Haryono (TP07206) belum dimasukkan:** `db_pak` tidak punya KPI untuknya; sheet "Kharis H (Pengembangan)" ada di folder **Dep. Komersial** (`Reviw Roys_02 Pemasaran Produk & Pengelolaan Pelanggan … REV2.xlsx`, jabatan di Excel "Koordinator Tim Pengembangan Pasar (Program Pengembangan)", 15 KPI = 100%), sedangkan di sistem ia "VP Pengembangan & Perijinan Produk (Pengembangan)" di Departemen Riset & Pengembangan. Menunggu user cek departemen yang benar.
- Sheet "Candal Produksi" (file Produksi `#CONTOH PENYUSUNAN …`) hanya berisi jabatan "SVP Produksi" tanpa nama/NIK — belum bisa dicocokkan.
- **Kharis Haryono (TP07206) dimasukkan** setelah user memastikan sheet "Kharis H (Pengembangan)" ada di file Komersial: 15 KPI, 100%. Departemen/jabatan di tabel `users` tidak diubah (masih Riset & Pengembangan, "VP Pengembangan & Perijinan Produk (Pengembangan)"). Backup `Downloads\db_pak_backup_sebelum_kpi_kharis_20261216.sql`.
- **Sheet "Candal Produksi" (belum diapa-apakan, hanya dicatat):** file `#CONTOH PENYUSUNAN FORMULIR KPI INDIVIDU_PRODUKSI (Revisi).xlsx` (folder Dep. Produksi), sheet ke-35 dari 35 (setelah "Bayu Setiawan"). Nama/NIK kosong, jabatan "SVP Produksi", ±14 baris KPI (Optimasi Rencana Operasional Produksi, Laba Bersih, Material Balance Control, Order Fulfillment Rate, keselamatan kerja, Data Traceability & Documentation Compliance, 7 KPI Wajib); bobot terbaca janggal (mis. 0,8 dan 0,13). Kemungkinan milik Achmad Sholeh Azzawawi TP07207 (satu-satunya SVP Produksi; `db_pak` 30 baris, 100%) — menunggu konfirmasi user.

### Folder Staf Direktorat (16 Des 2026)
- File `FORMULA KPI TIM VERIFIKASI BARANG TRADING (PUPUK) 2026.xlsx` (Tim Verifikasi Penjualan Barang Trading/Pupuk), 4 sheet, `--format=section` + `--nik-override`: A Dimas Hamdayu Rizal (TP18392), Oedy Syarta Darasmanti (TP97191), Yayang Aritonang (TP07204), Wasit Aulawi (TP01194). Masing-masing 11 KPI, 100% (baris cascade pestisida yang disembunyikan di Excel dilewati). Keempatnya sebelumnya belum punya KPI; dimasukkan ke `db_pak` (backup `Downloads\db_pak_backup_sebelum_kpi_staf_direktorat_20261216.sql`).
- Anomali: NIK A Dimas di Excel tertulis TP19392, di sistem TP18392 (dipakai TP18392). Bagian "Satuan/kriteria/data konsolidasi" KPI baru ini kosong (importer tidak membacanya).
- **Suryo Hari Bowo (TP07211):** sheet "SURYO HARI BOWO" di `KPI Pak Bowo.xlsx` (Dep. Komersial) tertulis NIK "TP 11222" = NIK Purbo Sulistyo (VP Penjualan Wilayah I, sudah punya 30 KPI), sehingga importer menolak ("sudah pernah diimport"). NIK benar TP07211 → `--nik-override`. Dimasukkan: 18 KPI, 100% (backup `Downloads\db_pak_backup_sebelum_kpi_suryo_20261216.sql`). Saran ke HR: betulkan NIK di Excel itu. A Dimas Hamdayu Rizal tetap memakai TP18392 (Excel tertulis TP19392).

### Tabel B per 16 Des 2026 (setelah Staf Direktorat & Suryo): karyawan yang belum punya KPI 2026
- Total karyawan ber-KPI 2026 di `db_pak`: 226. Bobot ≠ 100: hanya Iwan Tirta TP12237 (80%).
- Belum punya KPI (9 akun = 8 karyawan + ADMIN01): Iis Ernawati TP14272 (ditahan, Excel 80%); Idham SP TP07203 (Komersial) dan Fajar Setyabudi TP10217 (Riset) — tidak ada di file Drive; Guntur Sulistiawan TP03198 dan Ganda Pradikta TP17348 (DPB PT Yasida) — tidak ada di file Drive; Sigit Pribadi T484823 (Direktur Keuangan), Grastayana Suki 2115308 (Direktur Operasi), Widodo Heru Sulistyo T434800 (Direktur Utama) — tidak ada di file Drive; ADMIN01 (akun admin, tidak perlu KPI).
- Sudah masuk sejak tabel B pertama (14 akun): A Dimas TP18392, Oedy TP97191, Yayang TP07204, Wasit TP01194 (folder Staf Direktorat) dan Suryo Hari Bowo TP07211 (NIK Excel salah).
- **Update tabel B (16 Des 2026):** Idham SP (TP07203) dan Fajar Setyabudi (TP10217) resign (sudah `users.aktif = 0` sejak 9 Des), jadi tidak perlu KPI dan dikeluarkan dari daftar tindak lanjut. Sisa yang belum punya KPI: Iis Ernawati (ditahan), Guntur Sulistiawan, Ganda Pradikta, Sigit Pribadi, Grastayana Suki, Widodo Heru Sulistyo (+ ADMIN01 akun admin).

### Impor KPI Bag. Riset & Daltas (16 Des 2026)

File `02 Formulir KPI Individu Bag. Riset & Daltas 161226.xlsx` (12 sheet, format `section-flat`) diimpor ke `db_pak` lewat DB sementara (`db_imp`, sudah di-drop). Backup: `~/Downloads/db_pak_backup_sebelum_kpi_riset_daltas_20261216.sql`.

- 12 orang sudah punya KPI 2026 (bukan orang baru): Teguh Apriyanto TP13250, Endah TP11220, Yanri TP16327, Citra TP19414, Sevriya TP14263, Itiyah TP16328, Dian TP18380, Firmanta TP14270, Dimas Trisna TP18379, Hengky TP19442, Gustaf TP15301, Kiki TP19433.
- Hasil: 113 baris diperbarui, 1 ditambah, 1 dihapus. Semua tetap bobot 100%.
- Itiyah: file tidak memuat KPI wajib (Kepemimpinan), 7 baris wajib lama dipertahankan (aturan yang sama dengan impor sebelumnya).
- Format `section` membaca 0 KPI untuk file ini, jadi dipakai `section-flat`.

### KPI Wajib dilengkapi untuk semua karyawan (16 Des 2026)

Cek menemukan 34 orang ber-KPI 2026 tanpa 7 KPI Wajib (tipe Kepemimpinan, sub "KPI Wajib", bobot 0) dan 2 orang kurang 1 baris (TP16336, TP19403: Risk Management Compliance). Semuanya ditambahkan dari template 7 baris standar (salinan milik TP2115300): 240 baris. Bobot total tidak berubah (KPI Wajib bobot 0). Sekarang semua orang ber-KPI punya 7 KPI Wajib. Backup: `~/Downloads/db_pak_backup_sebelum_tambah_kpi_wajib_20261216.sql`.
Catatan: 7 akun tanpa KPI sama sekali (tabel B) belum punya KPI Wajib; ikut dibuat saat KPI mereka masuk.

### Hapus Dhimas Agustian Prasetyo (TK25307) (16 Des 2026)

Dhimas (Pelaksana Satu Distribusi Produk, Rantai Pasok) ternyata tidak seharusnya punya akun dan KPI. Dihapus dari `db_pak`: akun `users`, 16 baris `kpi_individu` (9 nonwajib + 7 wajib), 20 baris `kenal_karyawan`, 1 `atasan_karyawan`, 1 `penilai_soft_comp` miliknya, serta namanya dikosongkan dari 5 slot penilai orang lain. Backup: `~/Downloads/db_pak_backup_sebelum_hapus_dhimas_20261216.sql`.

**Update tabel B (16 Des 2026):** Direksi (Grastayana Suki 2115308 = Direktur Operasi, Plt Direktur Utama; Sigit Pribadi T484823 = Direktur Keuangan) tidak memakai KPI individu karena level tertinggi, hanya approve. Jadi tidak ada KPI yang perlu dibuat/ditunggu dari HR. Sisa yang belum punya KPI: Iis Ernawati (ditahan), Guntur Sulistiawan, Ganda Pradikta, Widodo Heru Sulistyo (belum dikonfirmasi) (+ ADMIN01).

### Hapus akun Widodo Heru Sulistyo (T434800) (16 Des 2026)

Widodo (Direktur Utama) sudah tidak di perusahaan; akun dihapus dari `db_pak` beserta relasinya (4 baris `atasan_karyawan` tempat dia jadi atasan, kenal_karyawan, penilai_soft_comp, dan namanya dikosongkan dari slot penilai orang lain). Tidak punya KPI. Efek: Sigit, Suki, Guntur Sulistiawan, Ganda Pradikta kini tanpa atasan di `atasan_karyawan` periode 2026. Guntur dan Ganda perlu atasan baru. Backup: `~/Downloads/db_pak_backup_sebelum_hapus_widodo_20261216.sql`. ADMIN01 (Admin SDM) belum diubah, menunggu konfirmasi.

Atasan Guntur Sulistiawan (TP03198) dan Ganda Pradikta (TP17348) untuk 2026 diisi Sigit Pribadi (T484823) menggantikan Widodo.

Koreksi: atasan Guntur (TP03198) dan Ganda (TP17348) untuk 2026 adalah Grastayana Suki (2115308, Plt Direktur Utama), bukan Sigit.

Iwan Tirta (TP12237): 2 KPI Strategis Unit (Pelatihan K3LH, Pengelolaan Manajemen Risiko K3LH) dinaikkan dari 10% jadi 20% masing-masing, total jadi 100%. Sekarang semua karyawan ber-KPI 2026 bobotnya 100%. Backup: `~/Downloads/db_pak_backup_sebelum_iwan_tirta_20261216.sql`.

### Aturan bobot KPI "Laba Bersih" menurut jabatan (17 Des 2026)

Permintaan: sistem mengenali level jabatan untuk bobot Laba Bersih. Aturan (`app/Services/BobotLabaBersih.php`, `untukJabatan()`): SVP/SPM/Staf Utama 5%, VP/Staf Madya 4%, Staf Muda 3%, Staf Pemula 2%, Pelaksana 1% (awalan Pj./Pjs. diabaikan; AVP, direksi dan lainnya tanpa aturan). Kaidah Muda/Pemula/Pelaksana disimpulkan dari data yang ada (mayoritas sudah begitu), perlu dikonfirmasi.
- Command audit (hanya baca): `php artisan kpi:cek-bobot-laba 2026`. Hasil di db_pak: 9 karyawan menyimpang, sebagian besar berjabatan "(Pengembangan)" yang bobotnya mengikuti level lebih rendah (Staf Muda 1/2, Staf Pemula 1), dan Staf Muda 4% (Agung, Rizal Alfian, Riki). Belum diubah karena mengubah bobot menggeser total 100%.
- Belum dipasang sebagai validasi di form KPI/impor. Tes: `tests/Unit/BobotLabaBersihTest.php`.
- Daftar karyawan ber-KPI dan total bobot: `~/Downloads/Daftar_KPI_2026_dan_Bobot_20261217.xlsx` (225 orang, semua 100%).

**Validasi bobot Laba Bersih terpasang (17 Des 2026):**
- Form tambah/edit KPI (`SimpanKpiIndividuRequest`, termasuk jalur admin yang memakai NIK karyawan dari route): KPI bernama "Laba Bersih..." ditolak (422, error di field bobot) kalau bobotnya tidak sama dengan aturan jabatan karyawan, mis. "harus 4%". Jabatan tanpa aturan (AVP, direksi) dan KPI lain tidak dicek.
- Impor Excel lewat web (pratinjau) dan command `kpi:import-excel`: ditampilkan sebagai peringatan, tidak memblokir (karena Excel unit sendiri ada yang menyimpang, mis. 9 orang di tabel audit).
- Tes: 2 tes baru di `KpiIndividuValidasiTest`; full suite 210 lulus (1661 assertion).

### Ringkasan 16-17 Des 2026 (pelengkap)

- Impor Excel Riset & Daltas (12 orang) sudah masuk; `db_pak` sekarang 225 orang ber-KPI 2026; 216 bobot 100%, 9 orang sengaja tidak 100% (Laba Bersih mengikuti aturan jabatan, KPI Strategis tetap sesuai Excel unit; lihat bagian Revisi 17 Des). Iwan Tirta dikoreksi: 2 KPI Strategis Unit 10% -> 20%.
- Semua orang ber-KPI kini punya 7 KPI Wajib (ditambah 240 baris untuk 36 orang).
- Dhimas Agustian Prasetyo (TK25307) dan Widodo (T434800) dihapus dari `db_pak`; Guntur & Ganda beratasan Grastayana Suki. Direksi (Suki, Sigit) tidak memakai KPI individu.
- Demo (`db_cek`, link tunnel) ditimpa salinan terbaru `db_pak` pada 17 Des dan penutupan terjadwalnya dihapus, jadi demo terbuka. Penutupan sistem terjadwal tetap hanya di demo.
- Aturan bobot Laba Bersih per jabatan: validasi form + peringatan impor (lihat bagian di atas).
- Belum diputuskan: ADMIN01 (Admin SDM) dihapus atau tidak; jabatan Pak Suki ditambah "(Plt Direktur Utama)"; apakah aturan Staf Muda 3% / Pemula 2% / Pelaksana 1% benar; impor diblokir atau cukup peringatan. (9 karyawan bobot Laba Bersih menyimpang sudah disamakan 17 Des.)
- Belum dilakukan: deploy kode baru ke server, regenerate ekspor DB hosting, bersihkan demo (stop tunnel dan server, `drop database db_cek`).

### Samakan bobot Laba Bersih 9 karyawan (17 Des 2026)

Atas permintaan, bobot Laba Bersih 9 karyawan yang menyimpang disamakan dengan aturan jabatan; selisihnya diserap KPI Strategis Unit terbesar masing-masing supaya total tetap 100%:
Agung TP19418 (Laba 4->3, Pengembangan produk baru 28->29), Rizal Alfian TP18369 (4->3; Ketepatan Waktu Penerbitan PR 20->21), Riki TP16321 (4->3; Omzet Bahan Kimia 28->29), Achtya TP15284 (1->3; Kunjungan Kios 30->28), Fensian TP09216 (2->3; Pencapaian Omzet 30->29), Anugerah TP19416, Siti TP16340, Syarif TP15282, Wimala TP19412 (Laba 1->2; Kunjungan Kios 30->29). Hasil: `kpi:cek-bobot-laba` 0 menyimpang, semua total 100%. Backup: `~/Downloads/db_pak_backup_sebelum_samakan_bobot_laba_20261217.sql`. Catatan: bobot Strategis Unit mereka kini berbeda dari Excel unit; kalau unit keberatan, Excel perlu direvisi.

**Revisi (17 Des 2026):** penyesuaian KPI Strategis di atas dibatalkan (dikembalikan sesuai Excel unit; backup `~/Downloads/db_pak_backup_sebelum_kembalikan_strategis_20261217.sql`). Bobot Laba Bersih 9 karyawan tetap sesuai aturan jabatan, sehingga total bobot mereka sengaja tidak 100%: 99% (Agung TP19418, Rizal Alfian TP18369, Riki TP16321), 101% (Anugerah TP19416, Fensian TP09216, Siti TP16340, Syarif TP15282, Wimala TP19412), 102% (Achtya TP15284). Daftarnya ada di sheet "Bobot bukan 100%" pada `~/Downloads/Daftar_KPI_2026_dan_Bobot_v2_20261217.xlsx`. Jadi 216 orang 100% dan 9 orang tidak 100%.

### Reset pilihan Soft Comp Guntur Sulistiawan (17 Des 2026)

Guntur (Staf Utama DPB PT Yasida, level SVP = SVP/SPM/Staf Utama) tidak melihat calon pilihan karena 3 jatah pilihannya sudah terisi otomatis oleh `softcomp:isi-pilihan-setara` (15 Des 06:30: Yayang Aritonang, Wasit Aulawi, Netti Yuniatiningrum). Karena penilai harus memilih sendiri, 3 pilihan itu dikosongkan (slot Guntur di baris ketiga orang itu); sekarang sisa jatah 3 dan 11 calon sesama level tampil. Pilihan Yayang atas Guntur tidak diubah. Backup: `~/Downloads/db_pak_backup_sebelum_reset_pilihan_guntur_20261217.sql`.
Catatan: perintah isi-pilihan-setara juga mengisi 30 pasangan untuk Staf Utama/SPM/Staf Madya lain (Suhendro, Yayang, Wasit, Netti, Didik, Dodik, Ika, Edy, Suryo); belum direset, menunggu keputusan.

**Reset pilihan Soft Comp level setara (17 Des 2026):** atas permintaan, pilihan yang diisi otomatis oleh `softcomp:isi-pilihan-setara` untuk 9 Staf Utama/SPM/Staf Madya lain (Suhendro, Yayang, Wasit, Netti, Didik, Dodik, Ika, Edy, Suryo) dikosongkan: 27 pasangan (tambah 3 milik Guntur = 30). Tidak ada pasangan yang sudah punya sesi penilaian. Sekarang semua 10 orang (termasuk Guntur) punya sisa jatah 3 dan memilih sendiri. Backup: `~/Downloads/db_pak_backup_sebelum_reset_pilihan_setara_20261217.sql`. Jangan jalankan lagi `softcomp:isi-pilihan-setara` kecuali memang mau diisi otomatis.

**Demo disegarkan lagi (17 Des 2026):** `db_cek` (link tunnel demo) ditimpa salinan `db_pak` terbaru setelah reset pilihan Soft Comp level setara, jadi Guntur dan 9 Staf Utama/SPM/Staf Madya lain melihat calon sesama level di demo. Penutupan sistem tidak ada di demo (terbuka). Perubahan yang dibuat di demo sebelumnya hilang. Link tunnel tetap sama selama proses tunnel tidak dimatikan.

**Uji Chrome halaman Soft Comp (17 Des 2026):** di salinan DB uji (server terpisah port 8767, sudah dimatikan dan DB-nya di-drop), login sebagai Guntur (Staf Utama), Suhendro (Staf Utama), Netti (SPM), Dodik (Staf Madya), Edy (Pj. Staf Madya). Semua melihat "Pilih 3 orang lagi" dan blok "Satu Level Jabatan": 11 orang untuk SVP/SPM/Staf Utama, 20 untuk Dodik dan 16 untuk Edy (VP/Staf Madya). Guntur memilih satu orang: sisa jadi 2 dan daftar sesama level berkurang jadi 10. Password uji hanya di salinan DB itu.

### Impor Excel Komersial (17 Des 2026)

4 file baru di Downloads: `Review Roys_02 Perencanaan & Korpo ... REV2.xlsx` (dan salinan "(1)", hanya beda 1 teks formulasi di sheet M Rudy S, tidak diimpor), `02 Penjualan All Wilayah ... REV1 (1).xlsx` (65 sheet), dan `KPI CASCADE RENDAL_Rev_1.xlsx` (bukan form KPI individu: sheet cascade/dashboard, tidak diimpor).
- Diimpor ke DB sementara lalu dibandingkan dengan `db_pak`: 72 orang (11 dari REV2, 61 dari Penjualan, format `section`), 71 sudah sama persis, hanya Robby Ariesta Bram (2166527) beda: nomor urut 3 KPI Teknis Individu (12, 13, 14 jadi 1, 2, 3); sudah diterapkan. Backup: `~/Downloads/db_pak_backup_sebelum_kpi_komersial_rev_20261217.sql`.
- Override NIK karena salah ketik/kosong di Excel: Tiwit TP15294, Adriani TP16333, Zulpan TP16334, David M TP19434, sheet "Fensian (Pengembangan)" TP09216 (Excel menulis TP16335 milik Moh Sohib), Vendi Riyanto TP26462 (Excel TK24303), Mas Tanjung TP26463 (NIK kosong). Dua terakhir dicocokkan dari nama dan jabatan.
- Sheet bukan karyawan dilewati: 2 sheet VAM, "Pengembangan (PPD Luar Jawa)", "Adm Penj Pelaksana" (template kosong).
- Bobot Excel tidak 100% untuk 7 orang (sama dengan db_pak): Achtya 102, Anugerah/Syarif/Wimala/Siti/Fensian 101, Riki 99 (Laba Bersih mengikuti aturan jabatan).

**Update Excel Komersial v2 (17 Des 2026 16:09):** unit memperbarui `Review Roys_02 ... REV2.xlsx` dan `02 Penjualan All Wilayah ... REV1.xlsx` (tanpa "(1)"). Diimpor ulang dan dibandingkan: 7 orang berubah satu KPI Omzet supaya total 100%: Fensian TP09216 (c. Penilaian Kinerja Petugas Daerah 6 -> 5), Syarif TP15282, Siti TP16340, Wimala TP19412, Anugerah TP19416 (Omzet hasil ODP 15 -> 14), Achtya TP15284 (ODP 15 -> 13), Riki TP16321 (Omzet Bahan Kimia 28 -> 29). Sudah diterapkan ke `db_pak`; ke-7 orang kini 100%. Backup: `~/Downloads/db_pak_backup_sebelum_kpi_komersial_rev2b_20261217.sql`. Sisa bobot bukan 100% hanya Agung TP19418 dan Muhammad Rizal Alfian TP18369 (99%), Excel unit mereka belum diperbarui.

**Daftar bobot belum 100% (17 Des 2026, setelah Excel Komersial v2):** dari 225 orang ber-KPI 2026, 223 sudah 100%. Sisa 2 orang masing-masing 99%: Muhammad Rizal Alfian TP18369 (Staf Muda Perencanaan & Pengendalian Produksi) dan Agung Wicaksono TP19418 (Staf Muda Perencanaan & Pengembangan Produk). Penyebab: Laba Bersih mengikuti aturan jabatan (3%), sedangkan Excel unit masih mengikuti bobot lama. Menunggu Excel revisi unit (Produksi untuk Rizal, Riset & Pengembangan untuk Agung).

**Demo disegarkan lagi (17 Des 2026, setelah Excel Komersial v2):** `db_cek` ditimpa salinan `db_pak` terbaru; penutupan sistem tidak ada, demo terbuka.

**Agung Wicaksono (TP19418) = Plt Kabag, Laba Bersih 4% (17 Des 2026):** jabatan di sistem masih "Staf Muda ...", tapi tugasnya Plt Kabag sehingga Laba Bersih 4% (sesuai Excel unit). Laba Bersih-nya dikembalikan 4%, total 100%. Aturan `BobotLabaBersih` mendapat pengecualian per NIK (`PENGECUALIAN = ['TP19418' => 4]`) yang dipakai form, pratinjau impor, command impor dan audit `kpi:cek-bobot-laba`. Tes unit ditambah. Backup: `~/Downloads/db_pak_backup_sebelum_laba_agung_20261217.sql`. Sisa belum 100%: hanya Muhammad Rizal Alfian TP18369 (99%); Excel terbarunya (`KPI CASCADE RENDAL_Rev_1.xlsx`, sheet " M. Rizal Alfian") sudah 100% dengan Laba 3% dan Efektivitas Monitoring dan Identifikasi Risiko Operasional 10% (di sistem 9%), belum diterapkan.

**Rizal Alfian (TP18369) diperbarui (17 Des 2026):** memakai sheet " M. Rizal Alfian" di `KPI CASCADE RENDAL (1).xlsx` (terbaru, 16:19). Baris terlihat total 100% (baris tersembunyi diabaikan), Laba Bersih 3%. Satu-satunya beda dengan sistem: Efektivitas Monitoring dan Identifikasi Risiko Operasional 9 -> 10. Sudah diterapkan; Rizal kini 100%. Sekarang semua 225 orang ber-KPI 2026 bobotnya 100%. Backup: `~/Downloads/db_pak_backup_sebelum_kpi_rizal_20261217.sql`. Catatan: importer belum bisa membaca sheet Rizal di file ini (header Nama/NIK kosong), jadi diterapkan langsung per baris.

**Demo disegarkan lagi (17 Des 2026, setelah Rizal dan Agung):** `db_cek` ditimpa salinan `db_pak` terbaru; semua karyawan ber-KPI 100%, penutupan sistem tidak ada.

**Status akhir bobot (17 Des 2026):** semua 225 karyawan ber-KPI 2026 bobotnya 100% (menggantikan catatan "sisa Rizal dan Agung 99%" di atas). Pengecualian Laba Bersih: Agung Wicaksono TP19418 (Plt Kabag) 4%. Tabel B (belum punya KPI) tetap: Iis Ernawati (ditahan), Guntur Sulistiawan, Ganda Pradikta, ADMIN01.
