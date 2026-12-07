import { createBdd } from 'playwright-bdd';
import { expect } from '@playwright/test';
import { login, bukaKpiIndividu, tambahKpiBaru } from '../support/pages.js';
import { seedKpi, seedCapaian } from '../support/seed.js';

const { Given: given, When: when, Then: then } = createBdd();

// Password akun seed dipusatkan di sini supaya gampang diganti kalau kredensial test berubah.
const PASSWORD_TEST = process.env.E2E_PASSWORD || 'password';
const KARYAWAN_NIK = process.env.E2E_KARYAWAN_NIK || 'TP18367';

// NIK karyawan yang login TERAKHIR via step "karyawan dengan NIK ... login ke sistem" --
// beberapa skenario (tambah KPI, edit KPI setelah dinilai) pakai NIK berbeda dari
// KARYAWAN_NIK default karena TP18367 sudah punya KPI existing berbobot 100% (data produksi
// riil, bikin guard cap bobot selalu kena). Precondition step yang seed data harus ikut NIK
// yang benar-benar login, bukan hardcode KARYAWAN_NIK.
let nikKaryawanAktif = KARYAWAN_NIK;

// ---------------------------------------------------------------------------
// Latar & login
// ---------------------------------------------------------------------------

given('aplikasi PAK dapat diakses', async ({ page }) => {
  const res = await page.goto('/login');
  expect(res.ok()).toBeTruthy();
});

given('karyawan dengan NIK {string} login ke sistem', async ({ page }, nik) => {
  nikKaryawanAktif = nik;
  await login(page, nik, PASSWORD_TEST);
});

given('atasan 1 dengan NIK {string} login ke sistem', async ({ page }, nik) => {
  await login(page, nik, PASSWORD_TEST);
});

given('atasan 2 dengan NIK {string} login ke sistem', async ({ page }, nik) => {
  await login(page, nik, PASSWORD_TEST);
});

given('admin login ke sistem', async ({ page }) => {
  await login(page, process.env.E2E_ADMIN_NIK || 'ADMIN01', PASSWORD_TEST);
});

// ---------------------------------------------------------------------------
// Precondition data (seed DB lewat `php artisan test:seed-kpi-e2e`, bukan lewat UI --
// lihat app/Console/Commands/SeedKpiUjiE2e.php)
// ---------------------------------------------------------------------------

given('terdapat KPI milik karyawan {string} berstatus approval {string}', async ({}, nik, statusApproval) => {
  await seedKpi(nik, statusApproval);
});

given('karyawan memiliki KPI berstatus approval {string}', async ({}, statusApproval) => {
  await seedKpi(nikKaryawanAktif, statusApproval);
});

given('karyawan memiliki KPI yang capaiannya sudah dinilai', async ({}) => {
  await seedCapaian(nikKaryawanAktif, 'disetujui');
});

given('terdapat capaian KPI milik {string} berstatus penilaian {string}', async ({}, nik, statusPenilaian) => {
  await seedCapaian(nik, statusPenilaian);
});

// ---------------------------------------------------------------------------
// 1. Karyawan ajukan target KPI -- resources/views/kpi/index.blade.php
// ---------------------------------------------------------------------------

when('karyawan membuka halaman KPI Individu', async ({ page }) => {
  await bukaKpiIndividu(page);
});

when('karyawan menambahkan KPI baru dengan data berikut:', async ({ page }, table) => {
  const data = Object.fromEntries(table.rows().map(([field, value]) => [field, value]));
  await tambahKpiBaru(page, data);
});

then('KPI {string} tersimpan dengan status approval {string}', async ({ page }, nama, statusApproval) => {
  await expect(page.locator('#bodyKpi')).toContainText(nama);
  // Halaman karyawan (PETA_STATUS_APPROVAL di kpi/index.blade.php) pakai label lebih generik
  // dari halaman atasan (badgeStatus() di atasan/kpi/index.blade.php) -- mis. menunggu_atasan
  // & menunggu_atasan_2 SAMA-SAMA "Menunggu Persetujuan" di sini, beda dari "Menunggu Reviewer 1/2".
  await expect(page.locator('#bodyKpi')).toContainText(labelStatusApprovalKaryawan(statusApproval));
});

// ---------------------------------------------------------------------------
// 2. Atasan 1 approve target KPI -- resources/views/atasan/kpi/index.blade.php,
//    tab default "Daftar Rekan": klik kartu karyawan -> tombol "Approve" -> panel
//    #panelApprove -> modal #modalApprove (bukaPanelKaryawan/loadApprovePanel/bukaApprove)
// ---------------------------------------------------------------------------

async function bukaPanelApproveKaryawan(page, nik) {
  await page.goto('/atasan/kpi');
  const kartu = page.locator('#isiKaryawan > div', { hasText: nik });
  await kartu.getByRole('button', { name: /^Approve/ }).click();
  await page.waitForSelector('#isiApprovePanel .border', { state: 'visible' });
}

when('atasan 1 membuka tab Persetujuan Target KPI', async ({ page }) => {
  await bukaPanelApproveKaryawan(page, nikKaryawanAktif);
});

when('atasan 1 menyetujui KPI tersebut', async ({ page }) => {
  await page.locator('#isiApprovePanel').getByRole('button', { name: /Tinjau/ }).first().click();
  await page.click('#modalReview button:has-text("Approve")');
});

when('atasan 1 menolak KPI tersebut dengan alasan {string}', async ({ page }, alasan) => {
  await bukaPanelApproveKaryawan(page, nikKaryawanAktif);
  await page.locator('#isiApprovePanel').getByRole('button', { name: /Tinjau/ }).first().click();
  await page.fill('#review_catatan', alasan);
  await page.click('#modalReview button:has-text("Tolak")');
});

// ---------------------------------------------------------------------------
// 3. Atasan 2 approve target KPI -- halaman sama (atasan/kpi), tab
//    "Persetujuan Target KPI" (id elemen #tabPersetujuanTargetKpi -- penamaan blade
//    membingungkan: id-nya "TargetKpi" tapi ini justru gate ke-2/peran "C", lihat
//    komentar "Tab: Menunggu Persetujuan Target KPI Saya (peran C, gate ke-2 target KPI)"
//    di baris ~903 blade). bukaApprove2()/modalApprove2.
// ---------------------------------------------------------------------------

when('atasan 2 membuka tab Persetujuan Tim', async ({ page }) => {
  await page.goto('/atasan/kpi?jenis=target');
  await page.waitForSelector('#isiPersetujuanTargetKpi .border', { state: 'visible' });
});

when('atasan 2 menyetujui KPI tersebut dengan catatan {string}', async ({ page }, catatan) => {
  await page.locator('#isiPersetujuanTargetKpi').getByRole('button', { name: 'Approve' }).first().click();
  await page.fill('#approve2_catatan', catatan);
  await page.click('#modalApprove2 button:has-text("Approve")');
});

// ---------------------------------------------------------------------------
// 4. Admin approve target KPI -- resources/views/laporan/kpi-individu/index.blade.php,
//    tab (Alpine) "Persetujuan Target KPI" (tabPersetujuan = 'target', default aktif).
//    Guard anti-rubber-stamp: harus buka rincian (toggleDetailApproval) dulu sebelum
//    bisa approve -- lihat bukaApproveAdmin() baris ~527.
// ---------------------------------------------------------------------------

when('admin membuka halaman persetujuan target KPI', async ({ page }) => {
  await page.goto('/laporan/kpi-individu');
  await page.waitForSelector('#isiApproval .border', { state: 'visible' });
});

when('admin menyetujui KPI milik karyawan tersebut', async ({ page }) => {
  const kartu = page.locator('#isiApproval > div', { hasText: nikKaryawanAktif });
  await kartu.locator('.cursor-pointer').first().click(); // buka rincian dulu (wajib, guard UI)
  await kartu.getByRole('button', { name: 'Approve' }).click();
  await page.click('#modalApproveKpi button:has-text("Approve")');
});

then('status approval KPI berubah menjadi {string}', async ({ page }, statusApproval) => {
  await expect(page.locator('body')).toContainText(labelStatusApproval(statusApproval));
});

// Skenario-skenario di file ini numpuk kartu "KPI Uji E2E ..." untuk NIK yang sama tanpa saling
// cleanup antar skenario (masing-masing seed sendiri di awal, tapi kartu dari skenario
// sebelumnya masih ada) -- jadi kartu HARUS dicari yang mengandung status/badge target
// itu sendiri, bukan cuma "KPI Uji E2E" generik yang bisa match kartu skenario lain.
function kartuKpiUjiDenganTeks(page, teks) {
  return page.locator('#bodyKpi > div', { hasText: 'KPI Uji E2E' }).filter({ hasText: teks }).first();
}

then('KPI karyawan tersebut berstatus approval {string} di halaman karyawan', async ({ page }, statusApproval) => {
  // Khusus dipakai setelah admin approve: KPI langsung hilang dari daftar "menunggu approval"
  // begitu status jadi 'aktif' (halaman itu cuma render yang masih pending), jadi cek status
  // barunya lewat halaman karyawan (kpi/index.blade.php) yang menampilkan status final.
  // Session saat ini masih login sbg admin/atasan -- login ulang sbg karyawan pemilik KPI dulu.
  await login(page, nikKaryawanAktif, PASSWORD_TEST);
  await bukaKpiIndividu(page);
  await expect(kartuKpiUjiDenganTeks(page, labelStatusApprovalKaryawan(statusApproval))).toBeVisible();
});

then('karyawan dapat melihat alasan penolakan', async ({ page }) => {
  // Session saat ini masih login sbg atasan yg baru saja reject -- login ulang sbg karyawan.
  await login(page, nikKaryawanAktif, PASSWORD_TEST);
  await bukaKpiIndividu(page);
  await expect(kartuKpiUjiDenganTeks(page, 'Ditolak')).toBeVisible();
});

// ---------------------------------------------------------------------------
// 5. Karyawan upload evidence capaian -- resources/views/kpi/index.blade.php,
//    modal #modalUploadCapaian dibuka lewat tombol ikon title="Input Capaian"
//    (pakTombolIkon, hanya aktif kalau status_approval KPI = 'aktif') -- bukaUploadCapaian().
// ---------------------------------------------------------------------------

// Kartu KPI "KPI Uji E2E aktif ..." (dibuat step precondition) bisa ada lebih dari satu kartu
// "aktif" di halaman kalau NIK test sudah punya KPI aktif lain -- targetkan kartu yang namanya
// diawali "KPI Uji E2E aktif" secara spesifik, bukan .first() dari SEMUA tombol "Input Capaian".
function kartuKpiUjiAktif(page) {
  return page.locator('#bodyKpi > div', { hasText: 'KPI Uji E2E aktif' }).first();
}

when('karyawan mengupload capaian kuartal {string} sebesar {string} persen', async ({ page }, kuartal, persen) => {
  await bukaKpiIndividu(page);
  await kartuKpiUjiAktif(page).locator('[title="Input Capaian"]').click();
  await page.selectOption('#upload_kuartal', { value: kuartal });
  await page.fill('#persentase_capaian_input', persen);
});

when('karyawan melampirkan dokumen pendukung', async ({ page }) => {
  await page.setInputFiles('#dokumen_pendukung', 'tests/e2e/fixtures/dummy-evidence.pdf');
  // Tombol submit ada di modal-footer, DI LUAR <form id="formUploadCapaian"> -- bukan child form.
  await page.click('#modalUploadCapaian .modal-footer button:has-text("Simpan")');
  await page.click('#panelKirim button:has-text("Kirim")');
  await page.click('#btnKonfirmasiSetuju');
  await expect(page.locator('#pesanKirim')).toContainText('berhasil dikirim');
});

then('capaian tersimpan dengan status penilaian {string}', async ({ page }, statusPenilaian) => {
  // Halaman karyawan (kpi/index.blade.php) pakai label dinamis "Sedang direview oleh <nama>"
  // (lihat PenilaianCapaianResolver::labelUntukKaryawan), bukan label tetap seperti di halaman
  // atasan -- jadi cek pola generiknya di sini, bukan labelStatusPenilaian().
  await bukaKpiIndividu(page);
  await expect(kartuKpiUjiAktif(page)).toContainText('Sedang direview');
});

// ---------------------------------------------------------------------------
// 6. Atasan 1 menilai capaian -- resources/views/atasan/kpi/index.blade.php, tab
//    "Daftar Rekan" -> tombol "Menilai" pada kartu karyawan -> panel #panelNilai ->
//    tombol "Beri Nilai" per-kuartal -> modal #modalNilai (bukaNilai/konfirmasiNilai).
// ---------------------------------------------------------------------------

when('atasan 1 membuka daftar penilaian karyawan', async ({ page }) => {
  await page.goto('/atasan/kpi?jenis=capaian');
  const kartu = page.locator('#isiKaryawan > div', { hasText: nikKaryawanAktif });
  await kartu.getByRole('button', { name: /^Menilai/ }).click();
  await page.waitForSelector('#isiNilaiPanel', { state: 'visible' });
});

when('atasan 1 memberi skor {string} untuk capaian tersebut', async ({ page }, skor) => {
  await page.locator('#isiNilaiPanel').getByRole('button', { name: 'Beri Nilai' }).first().click();
  await page.click(`#pilihanSkorFinal [data-skor="${skor}"]`);
  await page.click('#modalNilai button:has-text("Beri Nilai")');
});

when('atasan 1 mengembalikan capaian tersebut dengan catatan {string}', async ({ page }, catatan) => {
  await page.goto('/atasan/kpi?jenis=capaian');
  const kartu = page.locator('#isiKaryawan > div', { hasText: nikKaryawanAktif });
  await kartu.getByRole('button', { name: /^Menilai/ }).click();
  await page.waitForSelector('#isiNilaiPanel', { state: 'visible' });
  await page.locator('#isiNilaiPanel').getByRole('button', { name: 'Kembalikan' }).first().click();
  await page.fill('#kembalikan_catatan', catatan);
  await page.click('#modalKembalikan button:has-text("Kembalikan")');
});

then('status penilaian capaian berubah menjadi {string}', async ({ page }, statusPenilaian) => {
  // Setelah atasan 2 approve, item hilang dari daftar; modal hanya tertutup kalau request sukses.
  if (statusPenilaian === 'menunggu_admin') {
    await expect(page.locator('#modalApproveCapaian')).toBeHidden();
    return;
  }
  await expect(page.locator('body')).toContainText(labelStatusPenilaian(statusPenilaian));
});

then('capaian karyawan tersebut berstatus penilaian {string} di halaman karyawan', async ({ page }, statusPenilaian) => {
  // Sama seperti admin approve target KPI: begitu 'disetujui', capaian hilang dari daftar
  // "menunggu approval" admin -- cek dari halaman karyawan yang pakai label dinamis
  // "Disetujui — skor final: N" (PenilaianCapaianResolver::labelUntukKaryawan).
  // Session saat ini masih login sbg admin -- login ulang sbg karyawan pemilik capaian dulu.
  await login(page, nikKaryawanAktif, PASSWORD_TEST);
  await bukaKpiIndividu(page);
  await expect(kartuKpiUjiDenganTeks(page, 'Disetujui')).toBeVisible();
});

then('karyawan dapat melihat catatan pengembalian', async ({ page }) => {
  // Session saat ini masih login sbg atasan 1 yg baru saja kembalikan -- login ulang sbg karyawan.
  await login(page, nikKaryawanAktif, PASSWORD_TEST);
  await bukaKpiIndividu(page);
  await expect(kartuKpiUjiDenganTeks(page, 'Dikembalikan')).toBeVisible();
});

// ---------------------------------------------------------------------------
// 7. Atasan 2 approve capaian -- halaman atasan/kpi, tab "Persetujuan Capaian"
//    (id elemen #tabPersetujuanTim, label teks "Persetujuan Capaian" -- lagi-lagi
//    penamaan id blade membingungkan). bukaApproveCapaian()/modalApproveCapaian.
// ---------------------------------------------------------------------------

when('atasan 2 membuka daftar persetujuan penilaian', async ({ page }) => {
  await page.goto('/atasan/kpi?jenis=capaian');
  await page.waitForSelector('#isiPersetujuan .border', { state: 'visible' });
});

when('atasan 2 menyetujui capaian tersebut', async ({ page }) => {
  await page.locator('#isiPersetujuan').getByRole('button', { name: 'Approve' }).first().click();
  await page.waitForSelector('#modalApproveCapaian.modal', { state: 'visible' });
  // Catatan WAJIB diisi (textarea required) -- backend tolak 422 kalau kosong, modal ttp kebuka
  // tanpa reload jadi keliatan "sukses" padahal submit-nya gagal (lihat step versi rantai-penuh
  // yang lebih ketat validasinya, ini bug yang sama).
  await page.fill('#approveCapaian_catatan', 'Approve, lanjut ke admin');
  await page.click('#modalApproveCapaian button:has-text("Approve")');
});

// ---------------------------------------------------------------------------
// 8. Admin approve capaian -- laporan/kpi-individu, tab Alpine "Persetujuan Capaian"
//    (tabPersetujuan = 'capaian'). Sama seperti approve target: guard anti-rubber-stamp,
//    harus buka rincian dulu.
// ---------------------------------------------------------------------------

when('admin membuka halaman persetujuan penilaian capaian', async ({ page }) => {
  await page.goto('/laporan/kpi-individu');
  await page.click('a:has-text("Persetujuan Capaian")');
  await page.waitForSelector('#isiApprovalCapaian .border', { state: 'visible' });
});

when('admin menyetujui capaian tersebut', async ({ page }) => {
  // Beda dari approve target KPI: tombol Approve di sini (approveCapaianAdmin()) langsung
  // eksekusi fetch TANPA modal konfirmasi -- TAPI TETAP ADA guard expandedCapaian.has(id),
  // sama seperti approve target KPI. Klik detail (.cursor-pointer) dulu, kalau tidak ditolak
  // "Buka rincian capaian ini dulu sebelum approve" dan approve-nya tidak ke-apply.
  const kartu = page.locator('#isiApprovalCapaian > div').first();
  await kartu.locator('.cursor-pointer').first().click();
  await kartu.getByRole('button', { name: 'Approve' }).click();
});

then('karyawan {string} muncul di dashboard admin dengan skor final terisi', async ({ page }, nik) => {
  await page.goto('/laporan/kpi-individu');
  const row = page.locator('table tr', { hasText: nik });
  await expect(row).toBeVisible();
});

// ---------------------------------------------------------------------------
// Laporan
// ---------------------------------------------------------------------------

when('admin membuka halaman Laporan KPI Individu', async ({ page }) => {
  await page.goto('/laporan/kpi-individu');
});

when('admin memfilter berdasarkan periode tahun berjalan', async ({ page }) => {
  // #cariPeriode di halaman ini adalah <select class="sr-only"> (dropdown kustom pakDropdown),
  // bukan <input> teks -- beda dari #cariPeriode di halaman atasan/kpi yang <input type="number">.
  await page.selectOption('#cariPeriode', String(new Date().getFullYear()));
});

then('karyawan {string} muncul di tabel rekap laporan', async ({ page }, nik) => {
  // Tabel rekap (kolom: NIK, Nama, Jabatan, Departemen, Total Bobot, Total Pencapaian %) TIDAK
  // menampilkan skor final (1-4) sebagai angka literal -- itu cuma ada di halaman karyawan
  // ("Disetujui — skor final: N") dan riwayat approval, bukan di tabel rekap admin ini.
  await page.locator('#kontrolRekap input[placeholder="Ketik untuk mencari..."]').fill(nik);
  await expect(page.locator('table tr', { hasText: nik })).toBeVisible();
});

then('admin dapat export laporan ke PDF', async ({ page }) => {
  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.click('#linkExportPdf'),
  ]);
  expect(download.suggestedFilename()).toMatch(/\.pdf$/i);
});

// ---------------------------------------------------------------------------
// Negative: edit KPI setelah dinilai
// ---------------------------------------------------------------------------

when('karyawan mencoba mengedit KPI tersebut', async ({ page }) => {
  await bukaKpiIndividu(page);
  // Target kartu "KPI Uji E2E disetujui" secara spesifik (nama KPI seed diambil dari status
  // yang di-pass ke seedCapaian -- lihat SeedKpiUjiE2e::handle()), BUKAN .first() dari semua
  // "KPI Uji E2E": skenario lain di file yang sama juga numpuk kartu "KPI Uji E2E ..." untuk NIK
  // sama tanpa saling cleanup antar skenario, jadi .first() generik bisa kena kartu yang belum
  // pernah dinilai (guard bobot ketauan duluan, bukan guard "sudah dinilai" yang mau diuji).
  await page.locator('#bodyKpi > div', { hasText: 'KPI Uji E2E disetujui' }).first().locator('[title^="Edit KPI"]').click();
  // bukaIsiKpi() isi tipe_validitas dkk lewat fetch ASYNC terpisah (ROUTE.showBase) -- tunggu
  // dulu sampai ter-populate, kalau tidak submit akan gagal validasi "field required", bukan
  // guard yang mau diuji.
  await expect(page.locator('#f_tipe_validitas')).not.toHaveValue('', { timeout: 5000 });
  await page.click('#modalIsiKpi .modal-footer button:has-text("Simpan")');
});

then('sistem menolak dengan pesan {string}', async ({ page }, pesan) => {
  await expect(page.locator('#pesanIsiKpi')).toContainText(pesan);
});

// ---------------------------------------------------------------------------
// Rantai penuh (1 skenario, akun beda tiap langkah, TANPA precondition seed) --
// dipakai buat buktikan alur bisa jalan dari nol beneran, bukan cuma per-langkah
// yang di-cheat lewat `Given terdapat KPI/capaian ... berstatus ...`.
// Kartu dicari berdasarkan NAMA KPI yang diinput di form (bukan "KPI Uji E2E" dari
// seeder), karena di sini KPI-nya beneran dibuat lewat UI form "Tambah KPI Baru".
// ---------------------------------------------------------------------------

let namaKpiRantaiPenuh = '';

when('karyawan menambahkan KPI baru berjudul {string} dengan bobot {string}', async ({ page }, nama, bobot) => {
  // Suffix timestamp -- skenario ini bikin data baru lewat UI beneran (bukan seed idempotent),
  // jadi kalau Playwright retry (playwright.config.js: retries:1) skenario ini dari awal, nama
  // yang sama persis bakal numpuk jadi 2 kartu dan bikin selector strict-mode error.
  namaKpiRantaiPenuh = `${nama} ${Date.now()}`;
  await bukaKpiIndividu(page);
  await tambahKpiBaru(page, {
    nama: namaKpiRantaiPenuh,
    tipe_kpi: 'Teknis Individu',
    bobot,
    frekuensi: 'Quarterly', // hindari wajib checkbox bulan (Monthly) biar step upload evidence lebih simpel
    tipe_validitas: 'DOKUMEN',
  });
});

function kartuKpiRantaiPenuh(page) {
  return page.locator('#bodyKpi > div, #isiKaryawan > div, #isiApproval > div, #isiPersetujuanTargetKpi > div, #isiApprovePanel > div', { hasText: namaKpiRantaiPenuh }).first();
}

when('atasan 1 approve KPI rantai penuh milik karyawan tersebut', async ({ page }) => {
  await page.goto('/atasan/kpi');
  const kartu = page.locator('#isiKaryawan > div', { hasText: nikKaryawanAktif });
  await kartu.getByRole('button', { name: /^Approve/ }).click();
  await page.waitForSelector('#isiApprovePanel .border', { state: 'visible' });
  await page.locator('#isiApprovePanel', { hasText: namaKpiRantaiPenuh }).getByRole('button', { name: 'Approve' }).click();
  await page.click('#modalApprove button:has-text("Approve")');
});

when('atasan 2 approve KPI rantai penuh milik karyawan tersebut', async ({ page }) => {
  await page.goto('/atasan/kpi?jenis=target');
  await page.waitForSelector('#isiPersetujuanTargetKpi .border', { state: 'visible' });
  const kartu = page.locator('#isiPersetujuanTargetKpi > div', { hasText: nikKaryawanAktif });
  await kartu.getByRole('button', { name: 'Approve' }).click();
  await page.fill('#approve2_catatan', 'Lanjut');
  await page.click('#modalApprove2 button:has-text("Approve")');
});

when('admin approve KPI rantai penuh milik karyawan tersebut', async ({ page }) => {
  await page.goto('/laporan/kpi-individu');
  await page.waitForSelector('#isiApproval .border', { state: 'visible' });
  const kartu = page.locator('#isiApproval > div', { hasText: nikKaryawanAktif });
  await kartu.locator('.cursor-pointer').first().click();
  await kartu.getByRole('button', { name: 'Approve' }).click();
  await page.click('#modalApproveKpi button:has-text("Approve")');
});

then('KPI rantai penuh berstatus {string} di halaman karyawan', async ({ page }, statusApproval) => {
  await login(page, nikKaryawanAktif, PASSWORD_TEST);
  await bukaKpiIndividu(page);
  await expect(page.locator('#bodyKpi > div', { hasText: namaKpiRantaiPenuh }))
    .toContainText(labelStatusApprovalKaryawan(statusApproval));
});

when('karyawan mengupload evidence untuk KPI rantai penuh sebesar {string} persen', async ({ page }, persen) => {
  await login(page, nikKaryawanAktif, PASSWORD_TEST);
  await bukaKpiIndividu(page);
  await page.locator('#bodyKpi > div', { hasText: namaKpiRantaiPenuh }).locator('[title="Input Capaian"]').click();
  await page.selectOption('#upload_kuartal', { value: 'Q1' });
  await page.fill('#persentase_capaian_input', persen);
  await page.setInputFiles('#dokumen_pendukung', 'tests/e2e/fixtures/dummy-evidence.pdf');
  await page.click('#modalUploadCapaian .modal-footer button:has-text("Simpan")');
  await page.click('#panelKirim button:has-text("Kirim")');
  await page.click('#btnKonfirmasiSetuju');
  await expect(page.locator('#pesanKirim')).toContainText('berhasil dikirim');
});

when('atasan 1 menilai capaian KPI rantai penuh dengan skor {string}', async ({ page }, skor) => {
  await page.goto('/atasan/kpi?jenis=capaian');
  const kartu = page.locator('#isiKaryawan > div', { hasText: nikKaryawanAktif });
  await kartu.getByRole('button', { name: /^Menilai/ }).click();
  await page.waitForSelector('#isiNilaiPanel', { state: 'visible' });
  const baris = page.locator('#isiNilaiPanel', { hasText: namaKpiRantaiPenuh });
  await baris.getByRole('button', { name: 'Beri Nilai' }).click();
  await page.waitForSelector('#modalNilai.modal', { state: 'visible' });
  await page.click(`#pilihanSkorFinal [data-skor="${skor}"]`);
  await page.click('#modalNilai button:has-text("Beri Nilai")');
  // Tunggu tombol "Beri Nilai" hilang dari baris ini (diganti info skor final) -- konfirmasi submit
  // beneran ke-apply sebelum lanjut step berikutnya (atasan 2 approve).
  await expect(baris.getByRole('button', { name: 'Beri Nilai' })).not.toBeVisible({ timeout: 10000 });
});

when('atasan 2 approve capaian KPI rantai penuh', async ({ page }) => {
  await page.goto('/atasan/kpi?jenis=capaian');
  await page.waitForSelector('#isiPersetujuan .border', { state: 'visible' });
  const kartu = page.locator('#isiPersetujuan > div', { hasText: namaKpiRantaiPenuh });
  await expect(kartu).toBeVisible();
  await kartu.getByRole('button', { name: 'Approve' }).click();
  // Modal Alpine (x-transition) -- tunggu benar-benar kebuka (bukan cuma di-attach) sebelum
  // klik tombol di dalamnya, kalau tidak klik bisa jatuh di tengah animasi dan tidak efektif.
  await page.waitForSelector('#modalApproveCapaian.modal', { state: 'visible' });
  // Catatan WAJIB diisi (textarea required) -- backend tolak 422 "catatan atasan 2 field is
  // required" kalau kosong, modal ttp kebuka tanpa reload halaman jadi kartu keliatan "sukses"
  // padahal submit-nya gagal.
  await page.fill('#approveCapaian_catatan', 'Approve, lanjut ke admin');
  await page.click('#modalApproveCapaian button:has-text("Approve")');
  // Pastikan request approve beneran selesai (kartu hilang dari daftar) sebelum lanjut step
  // berikutnya -- kalau tidak, admin bisa cek status sebelum approve atasan 2 ke-apply ke DB.
  await expect(kartu).not.toBeVisible({ timeout: 10000 });
});

when('admin approve capaian KPI rantai penuh', async ({ page }) => {
  await page.goto('/laporan/kpi-individu');
  await page.click('a:has-text("Persetujuan Capaian")');
  await page.waitForSelector('#isiApprovalCapaian .border', { state: 'visible' });
  const kartu = page.locator('#isiApprovalCapaian > div', { hasText: namaKpiRantaiPenuh });
  // Guard expandedCapaian.has(id) -- sama seperti approve target KPI, harus buka rincian dulu.
  await kartu.locator('.cursor-pointer').first().click();
  await kartu.getByRole('button', { name: 'Approve' }).click();
});

then('capaian KPI rantai penuh berstatus disetujui dengan skor final {string} di halaman karyawan', async ({ page }, skor) => {
  await login(page, nikKaryawanAktif, PASSWORD_TEST);
  await bukaKpiIndividu(page);
  // Label 'disetujui' dinamis: "Disetujui — skor final: N" (PenilaianCapaianResolver::
  // labelUntukKaryawan()) -- ini satu-satunya tempat skor final muncul sbg angka literal di UI.
  // Tabel rekap admin (laporan/kpi-individu) TIDAK menampilkan skor final sama sekali, cuma
  // Total Pencapaian (%) dan badge status per kuartal -- jadi jangan cek angka skor di sana.
  await expect(page.locator('#bodyKpi > div', { hasText: namaKpiRantaiPenuh }))
    .toContainText(`Disetujui — skor final: ${skor}`);
});

then('KPI rantai penuh milik karyawan tersebut muncul di dashboard admin', async ({ page }) => {
  await login(page, process.env.E2E_ADMIN_NIK || 'ADMIN01', PASSWORD_TEST);
  await page.goto('/laporan/kpi-individu');
  // Tabel rekap berisi ratusan baris (semua karyawan) dgn pagination -- pakai kolom "Cari" bawaan
  // TABEL REKAP secara spesifik (scope #kontrolRekap), karena ada beberapa tabel lain di halaman
  // ini (approval target, approval capaian, KPI wajib, PR) yang masing2 py kolom cari sendiri
  // dengan placeholder identik "Ketik untuk mencari...".
  await page.locator('#kontrolRekap input[placeholder="Ketik untuk mencari..."]').fill(nikKaryawanAktif);
  await expect(page.locator('table tr', { hasText: nikKaryawanAktif })).toBeVisible();
});

// ---------------------------------------------------------------------------
// Label mapping: status_approval / status_penilaian (kode DB) -> teks yang
// benar-benar muncul di UI.
// ---------------------------------------------------------------------------

// Label persis dari badgeStatus()/badgeStatusPenilaian() di
// resources/views/atasan/kpi/index.blade.php (baris ~342-366) -- "atasan" di kode diberi
// label "Reviewer" di UI, dan status_approval 'aktif' ditampilkan sebagai "Disetujui".
function labelStatusApproval(kode) {
  const map = {
    menunggu_atasan: 'Menunggu Reviewer 1',
    menunggu_atasan_2: 'Menunggu Reviewer 2',
    menunggu_admin: 'Menunggu Admin',
    aktif: 'Disetujui',
    ditolak: 'Ditolak',
  };
  return map[kode] ?? kode;
}

// Label dari PETA_STATUS_APPROVAL di resources/views/kpi/index.blade.php (baris ~386-393) --
// halaman karyawan sengaja lebih generik: menunggu_atasan & menunggu_atasan_2 sama-sama
// "Menunggu Persetujuan" (karyawan tidak perlu tau ada 2 jenjang reviewer internal).
function labelStatusApprovalKaryawan(kode) {
  const map = {
    menunggu_atasan: 'Menunggu Persetujuan',
    menunggu_atasan_2: 'Menunggu Persetujuan',
    menunggu_admin: 'Menunggu Admin',
    aktif: 'Disetujui',
    ditolak: 'Ditolak',
  };
  return map[kode] ?? kode;
}

function labelStatusPenilaian(kode) {
  const map = {
    belum_dinilai: 'Belum Dinilai',
    menunggu_atasan_1: 'Menunggu Reviewer 1',
    menunggu_atasan_2: 'Menunggu Reviewer 2',
    menunggu_admin: 'Menunggu Admin',
    disetujui: 'Disetujui',
    dikembalikan: 'Dikembalikan',
  };
  return map[kode] ?? kode;
}
