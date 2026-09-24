// Page-object helpers tipis: satu fungsi per aksi, dipakai bareng antar step.
// Selector diambil langsung dari markup blade (id-based, karena form di-render lewat Alpine/vanilla JS).

// routes/web.php: POST /login pakai throttle:5,1 -- 5 percobaan per MENIT per IP (bukan per
// akun). Semua login dari Playwright datang dari IP yang sama (localhost), jadi skenario yang
// ganti-ganti akun berkali-kali (mis. rantai penuh: karyawan->atasan1->atasan2->admin, 8x login)
// bisa nabrak limit ini walau NIK-nya beda tiap kali -- server balas 429 dan waitForURL nunggu
// redirect yang tidak akan pernah terjadi sampai timeout.
//
// State-nya WAJIB di file (bukan variabel module-level in-memory) -- Playwright re-import
// module test untuk SETIAP test case (bahkan dalam worker & file yang sama, mis. tiap baris
// Scenario Outline/Examples), jadi variabel in-memory ke-reset tiap skenario dan tidak pernah
// benar-benar melacak akumulasi login lintas skenario.
import fs from 'node:fs';
import path from 'node:path';

const FILE_STATE_THROTTLE = path.join(process.cwd(), 'tests/e2e/.bdd-gen/.login-throttle-state.json');
const MAKS_LOGIN_PER_MENIT = 5;

function bacaTimestampLogin() {
  try {
    return JSON.parse(fs.readFileSync(FILE_STATE_THROTTLE, 'utf-8'));
  } catch {
    return [];
  }
}

function tulisTimestampLogin(daftar) {
  fs.mkdirSync(path.dirname(FILE_STATE_THROTTLE), { recursive: true });
  fs.writeFileSync(FILE_STATE_THROTTLE, JSON.stringify(daftar));
}

async function tungguJatahThrottle() {
  const sekarang = Date.now();
  let daftar = bacaTimestampLogin().filter((t) => sekarang - t <= 60_000);
  if (daftar.length >= MAKS_LOGIN_PER_MENIT) {
    const tungguMs = 61_000 - (sekarang - daftar[0]);
    if (tungguMs > 0) await new Promise((resolve) => setTimeout(resolve, tungguMs));
    return tungguJatahThrottle();
  }
  daftar.push(Date.now());
  tulisTimestampLogin(daftar);
}

export async function login(page, nik, password) {
  await tungguJatahThrottle();
  // Hapus sesi aktif dulu -- kalau tidak, /login langsung redirect ke dashboard (sudah login
  // sbg user sebelumnya) dan form #nik tidak pernah muncul. Dipakai buat re-login ganti role
  // di tengah skenario (mis. admin approve -> login ulang sbg karyawan buat cek hasilnya).
  await page.context().clearCookies();
  await page.goto('/login');
  await page.fill('#nik', nik);
  await page.fill('#password', password);
  await page.click('button[type="submit"]');
  await page.waitForURL((url) => !url.pathname.startsWith('/login'));
}

export async function bukaKpiIndividu(page) {
  await page.goto('/kpi-individu');
  await page.waitForSelector('#bodyKpi');
}

export async function tambahKpiBaru(page, data) {
  await page.click('text=Tambah KPI Baru');
  await page.fill('#f_nama', data.nama);
  await selectDropdown(page, 'f_tipe_kpi', data.tipe_kpi);
  await page.fill('#f_bobot', data.bobot);
  await selectDropdown(page, 'f_frekuensi', data.frekuensi);
  await selectDropdown(page, 'f_tipe_validitas', data.tipe_validitas);
  // Tombol "Simpan" ada di modal-footer, DI LUAR <form id="formIsiKpi"> -- bukan child form
  // (pola sama seperti modal Upload Capaian: simpanKpi() dipanggil via onclick, bukan submit).
  await page.click('#modalIsiKpi .modal-footer button:has-text("Simpan")');
}

// Dropdown custom (pakDropdown) menampilkan <select class="sr-only"> asli di belakang UI kustom.
// simpanKpi() baca value-nya langsung lewat getElementById().value, jadi cukup set value pakai
// value asli enum (bukan label tampilan yang ada embel-embel teks, mis. "Monthly — Dinilai tiap bulan").
async function selectDropdown(page, selectId, value) {
  await page.selectOption(`#${selectId}`, { value });
}

export async function bukaAtasanKpi(page) {
  await page.goto('/atasan/kpi');
}

export async function bukaLaporanKpi(page) {
  await page.goto('/laporan/kpi-individu');
}
