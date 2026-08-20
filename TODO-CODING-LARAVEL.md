# Todo List Fase Coding — Migrasi Laravel (Sistem PAK)

> **Bingung harus mulai dari mana?** Baca [LANGKAH-SELANJUTNYA.md](LANGKAH-SELANJUTNYA.md) dulu —
> isinya ringkasan posisi saat ini + langkah konkret berikutnya. Dokumen ini (TODO) adalah
> checklist detail per fase; dokumen itu adalah panduan urutan kerjanya.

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
- [x] **Di luar scope (dikonfirmasi tetap ditunda)**: `raportus.php`/`raportAdmin.php`/`hasilPAK.php` (raport PAK gabungan SKI+KKJ+Hard) baru relevan setelah Fase 3/4 ada; export PDF/Excel asli tetap Irisan 6/7 terpisah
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

### Sisa Fase 3 (BELUM)

- [ ] **Layar pengerjaan ujian oleh karyawan** — timer 15 menit, simpan otomatis, acak urutan jawaban, lanjutkan sesi yang tertunda (port `hardc.php` + `kerja_hard.php`). Tabel `sesi_ujian_hard` & `jawaban_sesi_hard` sudah siap menampung hasilnya.
- [ ] Dokumentasikan keputusan dead table subsistem B (tabel mana yang di-drop) dengan bukti verifikasi produksi
- [ ] Deploy staging, uji 1 siklus penuh
- [ ] Rollout, **nonaktifkan versi PHP lama modul Hard**

**Kriteria selesai Fase 3**: sama seperti Fase 2 + dokumentasi keputusan dead table. **Progres saat ini**: seluruh sisi admin selesai & teruji; tinggal layar pengerjaan ujian oleh karyawan.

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
