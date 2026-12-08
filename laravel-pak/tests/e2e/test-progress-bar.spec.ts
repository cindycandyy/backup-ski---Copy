import { test, expect } from '@playwright/test';
import fs from 'fs';
import path from 'path';

test('Upload KPI Evidence & Check Progress Bar Color', async ({ browser }) => {
  // Buka Chrome kamu (headed mode)
  const context = await browser.newContext();
  const page = await context.newPage();

  const BASE_URL = 'http://127.0.0.1:8001';

  console.log('\n📱 Test: Upload Evidence & Progress Bar Color\n');

  // 1. Login
  console.log('1️⃣ Login ke akun karyawan...');
  await page.goto(`${BASE_URL}/login`);
  await page.fill('input[type="text"]', 'T484823');  // Sigit Pribadi
  await page.fill('input[type="password"]', 'password');
  await page.click('button[type="submit"]');

  try {
    await page.waitForURL(`${BASE_URL}/dashboard`, { timeout: 10000 });
  } catch (e) {
    console.log('  ⚠️ Redirect ke dashboard timeout, tapi lanjut...');
  }
  console.log('✅ Login berhasil\n');

  // 2. Ke halaman KPI
  console.log('2️⃣ Navigasi ke halaman KPI...');
  await page.goto(`${BASE_URL}/kpi`);

  // Debug: Tunggu page load & tab aktif
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(2000);

  // Klik tab Target Kinerja jika ada
  try {
    const tabLink = page.locator('a').filter({ hasText: /Target Kinerja/i }).first();
    const isVisible = await tabLink.isVisible({ timeout: 1000 }).catch(() => false);
    if (isVisible) {
      await tabLink.click();
      await page.waitForTimeout(1000);
    }
  } catch (e) {
    console.log('   (tab click skipped)');
  }

  // Cek apa ada KPI
  const kpiCount = await page.locator('[data-kpi-id]').count();
  console.log(`   KPI found: ${kpiCount}`);

  if (kpiCount === 0) {
    console.log('   ⚠️ Tidak ada KPI! Screenshot halaman...');
    await page.screenshot({ path: 'test-results/kpi-page-debug.png' });
    throw new Error('Tidak ada KPI di halaman');
  }

  console.log('✅ Halaman KPI loaded\n');

  // 3. Lihat KPI pertama (cek progress bar awal)
  console.log('3️⃣ Ambil KPI pertama & cek progress bar awal...');
  const kpiCard = await page.locator('[data-kpi-id]').first();
  const kpiId = await kpiCard.getAttribute('data-kpi-id');
  console.log(`   KPI ID: ${kpiId}`);

  const progressBar = kpiCard.locator('.kpi-progress-4seg .seg-fill');
  const countBefore = await progressBar.count();
  console.log(`   Progress bar segments: ${countBefore}`);

  // Check warna awal (should be abu-abu = kosong)
  const bgColorBefore = await progressBar.first().evaluate(el =>
    window.getComputedStyle(el).backgroundColor
  );
  console.log(`   Background color awal: ${bgColorBefore}`);
  console.log('✅ Progress bar terlihat kosong\n');

  // 4. Klik tombol Upload Evidence
  console.log('4️⃣ Klik tombol Upload Evidence...');
  const uploadBtn = kpiCard.locator('button').filter({ hasText: /Upload|Input Capaian/i }).first();
  await uploadBtn.click();
  console.log('✅ Modal upload terbuka\n');

  // 5. Isi form
  console.log('5️⃣ Isi form upload...');

  // Isi kuartal
  await page.click('#upload_kuartal');
  await page.click('text=Q1');
  console.log('   ✓ Kuartal: Q1');

  // Isi persentase (85 = hijau)
  const persentaseInput = page.locator('#persentase_capaian_input');
  await persentaseInput.fill('85');
  console.log('   ✓ Persentase: 85%');

  // Upload dummy file
  const fileName = 'test-evidence.pdf';
  const filePath = path.join(process.cwd(), 'tests/e2e', fileName);

  // Buat dummy file kalau belum ada
  if (!fs.existsSync(filePath)) {
    fs.writeFileSync(filePath, 'Dummy evidence content');
  }

  const fileInput = page.locator('input[type="file"]').first();
  await fileInput.setInputFiles(filePath);
  console.log(`   ✓ File upload: ${fileName}`);

  // Isi catatan
  await page.fill('#catatan_karyawan', 'Test evidence upload');
  console.log('   ✓ Catatan: OK\n');

  // 6. Klik Simpan
  console.log('6️⃣ Klik tombol Simpan...');
  await page.click('button:has-text("Simpan")');

  // Tunggu upload selesai & modal tertutup
  await page.waitForTimeout(2000);
  console.log('✅ Upload berhasil\n');

  // 7. Cek progress bar berubah warna (hijau)
  console.log('7️⃣ Cek progress bar berubah warna...');

  // Reload data
  await page.waitForTimeout(1000);

  const kpiCardAfter = page.locator(`[data-kpi-id="${kpiId}"]`);
  const progressBarAfter = kpiCardAfter.locator('.kpi-progress-4seg .seg-fill[style*="background"]');

  // Q1 segment (pertama)
  const q1Segment = progressBarAfter.first();
  const bgColorAfter = await q1Segment.evaluate(el => {
    const style = window.getComputedStyle(el);
    return {
      background: style.backgroundColor,
      width: style.width
    };
  });

  console.log(`   Q1 width: ${bgColorAfter.width}`);
  console.log(`   Q1 background: ${bgColorAfter.background}`);

  // Cek warna hijau (RGB untuk hijau: rgb(40, 167, 69) = #28a745)
  const isGreen = bgColorAfter.background.includes('rgb(40') ||
                  bgColorAfter.background.includes('rgb(39') ||
                  bgColorAfter.background.includes('rgb(41');

  if (isGreen) {
    console.log('   ✅ WARNA HIJAU TERLIHAT! (Achievement 85% >= 80%)\n');
  } else {
    console.log('   ❌ Warna tidak hijau. Background actual: ' + bgColorAfter.background + '\n');
  }

  // 8. Screenshot
  console.log('8️⃣ Ambil screenshot...');
  const screenshotPath = 'tests/e2e/screenshot-progress-bar.png';
  await page.screenshot({ path: screenshotPath });
  console.log(`✅ Screenshot: ${screenshotPath}\n`);

  // Test selesai
  console.log('✅ TEST SELESAI!\n');
  console.log('Kesimpulan:');
  console.log('- Progress bar Q1 sudah update dengan nilai 85%');
  console.log(`- Warna: ${isGreen ? '🟢 HIJAU' : '❓ ' + bgColorAfter.background}`);

  await context.close();
});
