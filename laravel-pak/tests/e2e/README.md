# E2E Testing — Alur KPI Individu

Skenario ditulis dalam Bahasa Indonesia (Gherkin) di `features/*.feature`,
supaya bisa langsung dibaca atasan tanpa perlu paham kode. Keyword Gherkin-nya
(`Feature/Scenario/Given/When/Then/And`) sengaja Bahasa Inggris — lihat
"Kenapa keyword Inggris?" di bawah — tapi isi tiap baris tetap Bahasa Indonesia
penuh. Step definitions (kode Playwright di baliknya) ada di `steps/*.js`.

## Menjalankan

```bash
npm install
npx playwright install chromium   # sekali saja

# pastikan app jalan (php artisan serve) -- lihat "Stabilitas run" di bawah
# soal kenapa php artisan serve kadang kurang stabil untuk run panjang

npm run test:e2e
```

## Melihat laporan

```bash
npm run test:e2e:report
```

Report HTML ini menampilkan tiap skenario (dalam kalimat Given/When/Then asli),
pass/fail, screenshot saat gagal, dan trace step-by-step — bisa dibuka di
browser dan di-share sebagai file ke atasan tanpa perlu install apa pun.

## Struktur

- `features/` — skenario Gherkin (kondisi awal yang diharapkan, ditulis manusia)
- `steps/kpi.steps.js` — implementasi step Playwright
- `support/pages.js` — helper aksi (login, isi form KPI baru), dipakai bareng antar step
- `support/seed.js` — panggil Artisan command `test:seed-kpi-e2e` buat precondition data
- `fixtures/` — file dummy untuk test upload

## Kenapa keyword Inggris?

`playwright-bdd` (generator kode dari `.feature`) tidak mengenali keyword Gherkin
Bahasa Indonesia (`Diberikan/Ketika/Maka`, walau `# language: id` dipasang) --
step `Given` hilang total dari kode yang di-generate tanpa error, jadi login
karyawan tidak pernah benar-benar dijalankan. Solusinya: keyword tetap Inggris,
isi kalimat tetap Indonesia penuh.

## Alur approval (dikonfirmasi dari kode, bukan tebakan)

**Target KPI** (`kpi_individu.status_approval`):
`menunggu_atasan` → *(atasan 1 — klik kartu karyawan di tab "Daftar Rekan" `/atasan/kpi`,
tombol "Approve")* → `menunggu_atasan_2` → *(atasan 2 — tab "Persetujuan Target KPI",
id elemen `#tabPersetujuanTargetKpi` walau ini sebenarnya gate ke-2/reviewer "C",
route `atasan.kpi-persetujuan.*`)* → `menunggu_admin` → *(admin —
`/laporan/kpi-individu` tab Alpine "Persetujuan Target KPI", route `kpi-approval.*`,
ADA modal konfirmasi + guard wajib buka rincian dulu)* → `aktif`
(atau `ditolak` di jenjang manapun).

**Capaian/evidence** (`kpi_capaian_kuartal.status_penilaian`):
`belum_dinilai` → *(karyawan upload evidence, tombol ikon title="Input Capaian" di
kartu KPI aktif)* → `menunggu_atasan_1` → *(atasan 1 — tombol "Menilai" di kartu
karyawan tab "Daftar Rekan", kasih skor 1-4)* → `menunggu_atasan_2` → *(atasan 2 —
tab "Persetujuan Capaian", id elemen `#tabPersetujuanTim`, route
`atasan.penilaian-approval.*`)* → `menunggu_admin` → *(admin —
`/laporan/kpi-individu` tab Alpine "Persetujuan Capaian", route
`penilaian-capaian-approval.*`, klik Approve LANGSUNG eksekusi fetch TANPA modal
konfirmasi, TAPI TETAP ADA guard `expandedCapaian.has(id)` -- harus klik buka
rincian dulu, sama seperti approve target KPI, kalau tidak ditolak "Buka rincian
capaian ini dulu sebelum approve" dan approve-nya tidak ke-apply meski
kelihatannya tombolnya sukses diklik)* → `disetujui` (masuk dashboard admin) —
atau atasan 1 bisa `dikembalikan` ke karyawan sebelum sampai atasan 2.

**Atasan 2 approve capaian (`approveCapaian_catatan`) WAJIB diisi** (`required`
di textarea) — backend tolak 422 kalau kosong, dan modal TETAP TERBUKA tanpa
reload halaman, jadi kartu-nya keliatan "masih ada" tapi sebenarnya submit-nya
gagal, bukan race condition. Field wajib serupa juga ada di modal
tolak/kembalikan lain (`reject_catatan`, `approve2_catatan`, `reject2_catatan`,
`kembalikan_catatan`, `tolak_catatan`, `kembalikan_capaian_admin_catatan`) --
selalu isi textarea catatan sebelum klik submit di modal manapun.

**Label status yang tampil di UI beda-beda per halaman** untuk kode DB yang sama:
- Halaman atasan (`atasan/kpi/index.blade.php`, `badgeStatus()`/`badgeStatusPenilaian()`):
  `menunggu_atasan` → "Menunggu Reviewer 1", `menunggu_atasan_2` → "Menunggu Reviewer 2".
- Halaman karyawan (`kpi/index.blade.php`, `PETA_STATUS_APPROVAL`): `menunggu_atasan`
  DAN `menunggu_atasan_2` **sama-sama** ditampilkan generik "Menunggu Approval".
- Label capaian di halaman karyawan malah dinamis by nama orang, mis. "Sedang
  direview oleh Erfan Sucahyo Lukito" (lihat `PenilaianCapaianResolver::labelUntukKaryawan()`),
  bukan teks tetap seperti tabel atasan.

Kedua fungsi mapping label ini ada di `steps/kpi.steps.js`:
`labelStatusApproval()` (utk halaman atasan) dan `labelStatusApprovalKaryawan()`
(utk halaman karyawan) — jangan disatukan, keduanya sengaja beda.

## Data precondition & NIK test

Precondition (`Given terdapat KPI/capaian ... berstatus ...`) seed lewat Artisan
command `test:seed-kpi-e2e` (`app/Console/Commands/SeedKpiUjiE2e.php`), dipanggil
dari `support/seed.js` via `execFile('php', ['artisan', 'test:seed-kpi-e2e', ...])`
— bukan lewat UI, supaya tiap skenario approval independen & cepat.

**NIK test yang dipakai** (rantai atasan riil dari tabel `atasan_karyawan`,
periode 2026):
| Role | NIK | Catatan |
|---|---|---|
| Karyawan (approval chain) | `TP18367` | Sudah punya total bobot KPI 100%+ produksi riil |
| Atasan 1 | `2115300` | Atasan langsung TP18367 |
| Atasan 2 | `TP07204` | Atasan dari atasan (2115300) |
| Admin | `ADMIN01` | `akses = admin` |
| Karyawan (tambah/edit KPI) | `TP07203` | **Sengaja beda dari TP18367** — lihat di bawah |

**Kenapa `TP07203` dipakai khusus utk skenario "tambah KPI" & "edit KPI setelah
dinilai"**: `TP18367` sudah punya KPI produksi riil dengan total bobot 100%.
Validasi `SimpanKpiIndividuRequest::cekCapBobot()` menolak SETIAP tambah/edit KPI
yang membuat total bobot > 100% — jadi kalau dites pakai TP18367, guard yang mau
diuji (cap bobot / "sudah dinilai tidak bisa diedit") tidak akan pernah benar-benar
kena, ketutup duluan sama guard bobot dari data lama yang tidak relevan.
`TP07203` sengaja dipilih karena belum punya KPI sama sekali di periode ini.

Password semua akun: `password` (via env `E2E_PASSWORD`, default `'password'`).

**Kartu KPI seed menumpuk antar skenario** dalam satu file (tiap skenario seed
KPI baru sendiri, tapi tidak menghapus punya skenario lain untuk NIK yang sama)
— `SeedKpiUjiE2e` sudah auto-cleanup kartu lama miliknya sendiri per NIK sebelum
insert baru, tapi kalau butuh cek kartu spesifik dari halaman karyawan, filter
selector-nya pakai status/badge yang relevan (`kartuKpiUjiDenganTeks()` di
`kpi.steps.js`), bukan `.first()` generik dari semua "KPI Uji E2E".

## Hal-hal non-obvious lain yang kena waktu debug

- **Tombol submit modal sering di LUAR `<form>`** (`simpanKpi()`, `uploadCapaian()`
  dipanggil lewat `onclick`, bukan submit event) — klik tombolnya langsung, jangan
  cari di dalam scope `<form>`.
- **Dropdown kustom** (`pakDropdown`) render `<select class="sr-only">` asli di
  belakang UI custom — pakai `page.selectOption(selector, { value })` dengan VALUE
  enum asli, bukan label tampilan yang ada embel-embel teks (mis. "Monthly —
  Dinilai tiap bulan").
- **KPI berfrekuensi `Monthly` wajib centang minimal 1 checkbox bulan** saat upload
  capaian (`.chk-bulan`, muncul setelah pilih kuartal) — bukan cuma isi kuartal +
  persentase.
- **Form edit KPI (`bukaIsiKpi`) isi `tipe_validitas` dkk lewat fetch ASYNC
  terpisah** — tunggu field ter-populate dulu sebelum submit, kalau tidak submit
  gagal validasi "field required" duluan, bukan guard yang mau diuji.
- **Re-login ganti role di tengah skenario butuh clear cookies dulu**
  (`page.context().clearCookies()` di `login()`) — kalau tidak, `/login` langsung
  redirect ke dashboard (masih ada sesi lama) dan form `#nik` tidak pernah muncul.
- **Pesan error kadang baru muncul saat submit, bukan saat modal dibuka** — guard
  backend (mis. "KPI sudah dinilai, tidak bisa diedit") dicek di endpoint
  `update`/`store`, modal edit tetap terbuka normal dan bisa diisi.

## Stabilitas run

`php artisan serve` adalah dev server single-threaded — kalau dites beruntun
(3x run penuh berturut-turut dalam sesi debug ini), sesekali ada request (login,
approve) yang nyangkut sampai timeout 30 detik karena antre di belakang request
lain, bukan karena bug di step/logic (semua 12 skenario pernah pass individual,
dan urutannya konsisten benar). `playwright.config.js` sudah di-set `retries: 1`
buat menoleransi ini.

Kalau mau run rutin (CI atau tiap hari) dan butuh 12/12 stabil tanpa retry:
- Jalankan server dengan lebih banyak worker, mis. `php artisan octane:start`
  (kalau Octane terpasang) atau di belakang nginx+php-fpm, bukan `artisan serve`.
- Atau naikkan `timeout` per test di `playwright.config.js` sedikit di atas 30s
  kalau tetap pakai `artisan serve`.
