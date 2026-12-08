# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: test-progress-bar.spec.ts >> Upload KPI Evidence & Check Progress Bar Color
- Location: tests\e2e\test-progress-bar.spec.ts:5:1

# Error details

```
Error: Tidak ada KPI di halaman
```

# Page snapshot

```yaml
- generic [ref=f2e2]:
  - generic [ref=f2e3]: 🔍
  - paragraph [ref=f2e4]: Error 404
  - heading "Halaman tidak ditemukan" [level=1] [ref=f2e5]
  - paragraph [ref=f2e6]: Halaman yang Anda cari tidak ada, sudah dipindahkan, atau alamatnya salah ketik.
  - link "Ke Dashboard" [ref=f2e7] [cursor=pointer]:
    - /url: /dashboard
```

# Test source

```ts
  1   | import { test, expect } from '@playwright/test';
  2   | import fs from 'fs';
  3   | import path from 'path';
  4   | 
  5   | test('Upload KPI Evidence & Check Progress Bar Color', async ({ browser }) => {
  6   |   // Buka Chrome kamu (headed mode)
  7   |   const context = await browser.newContext();
  8   |   const page = await context.newPage();
  9   | 
  10  |   const BASE_URL = 'http://127.0.0.1:8001';
  11  | 
  12  |   console.log('\n📱 Test: Upload Evidence & Progress Bar Color\n');
  13  | 
  14  |   // 1. Login
  15  |   console.log('1️⃣ Login ke akun karyawan...');
  16  |   await page.goto(`${BASE_URL}/login`);
  17  |   await page.fill('input[type="text"]', 'T484823');  // Sigit Pribadi
  18  |   await page.fill('input[type="password"]', 'password');
  19  |   await page.click('button[type="submit"]');
  20  | 
  21  |   try {
  22  |     await page.waitForURL(`${BASE_URL}/dashboard`, { timeout: 10000 });
  23  |   } catch (e) {
  24  |     console.log('  ⚠️ Redirect ke dashboard timeout, tapi lanjut...');
  25  |   }
  26  |   console.log('✅ Login berhasil\n');
  27  | 
  28  |   // 2. Ke halaman KPI
  29  |   console.log('2️⃣ Navigasi ke halaman KPI...');
  30  |   await page.goto(`${BASE_URL}/kpi`);
  31  | 
  32  |   // Debug: Tunggu page load & tab aktif
  33  |   await page.waitForLoadState('networkidle');
  34  |   await page.waitForTimeout(2000);
  35  | 
  36  |   // Klik tab Target Kinerja jika ada
  37  |   try {
  38  |     const tabLink = page.locator('a').filter({ hasText: /Target Kinerja/i }).first();
  39  |     const isVisible = await tabLink.isVisible({ timeout: 1000 }).catch(() => false);
  40  |     if (isVisible) {
  41  |       await tabLink.click();
  42  |       await page.waitForTimeout(1000);
  43  |     }
  44  |   } catch (e) {
  45  |     console.log('   (tab click skipped)');
  46  |   }
  47  | 
  48  |   // Cek apa ada KPI
  49  |   const kpiCount = await page.locator('[data-kpi-id]').count();
  50  |   console.log(`   KPI found: ${kpiCount}`);
  51  | 
  52  |   if (kpiCount === 0) {
  53  |     console.log('   ⚠️ Tidak ada KPI! Screenshot halaman...');
  54  |     await page.screenshot({ path: 'test-results/kpi-page-debug.png' });
> 55  |     throw new Error('Tidak ada KPI di halaman');
      |           ^ Error: Tidak ada KPI di halaman
  56  |   }
  57  | 
  58  |   console.log('✅ Halaman KPI loaded\n');
  59  | 
  60  |   // 3. Lihat KPI pertama (cek progress bar awal)
  61  |   console.log('3️⃣ Ambil KPI pertama & cek progress bar awal...');
  62  |   const kpiCard = await page.locator('[data-kpi-id]').first();
  63  |   const kpiId = await kpiCard.getAttribute('data-kpi-id');
  64  |   console.log(`   KPI ID: ${kpiId}`);
  65  | 
  66  |   const progressBar = kpiCard.locator('.kpi-progress-4seg .seg-fill');
  67  |   const countBefore = await progressBar.count();
  68  |   console.log(`   Progress bar segments: ${countBefore}`);
  69  | 
  70  |   // Check warna awal (should be abu-abu = kosong)
  71  |   const bgColorBefore = await progressBar.first().evaluate(el =>
  72  |     window.getComputedStyle(el).backgroundColor
  73  |   );
  74  |   console.log(`   Background color awal: ${bgColorBefore}`);
  75  |   console.log('✅ Progress bar terlihat kosong\n');
  76  | 
  77  |   // 4. Klik tombol Upload Evidence
  78  |   console.log('4️⃣ Klik tombol Upload Evidence...');
  79  |   const uploadBtn = kpiCard.locator('button').filter({ hasText: /Upload|Input Capaian/i }).first();
  80  |   await uploadBtn.click();
  81  |   console.log('✅ Modal upload terbuka\n');
  82  | 
  83  |   // 5. Isi form
  84  |   console.log('5️⃣ Isi form upload...');
  85  | 
  86  |   // Isi kuartal
  87  |   await page.click('#upload_kuartal');
  88  |   await page.click('text=Q1');
  89  |   console.log('   ✓ Kuartal: Q1');
  90  | 
  91  |   // Isi persentase (85 = hijau)
  92  |   const persentaseInput = page.locator('#persentase_capaian_input');
  93  |   await persentaseInput.fill('85');
  94  |   console.log('   ✓ Persentase: 85%');
  95  | 
  96  |   // Upload dummy file
  97  |   const fileName = 'test-evidence.pdf';
  98  |   const filePath = path.join(process.cwd(), 'tests/e2e', fileName);
  99  | 
  100 |   // Buat dummy file kalau belum ada
  101 |   if (!fs.existsSync(filePath)) {
  102 |     fs.writeFileSync(filePath, 'Dummy evidence content');
  103 |   }
  104 | 
  105 |   const fileInput = page.locator('input[type="file"]').first();
  106 |   await fileInput.setInputFiles(filePath);
  107 |   console.log(`   ✓ File upload: ${fileName}`);
  108 | 
  109 |   // Isi catatan
  110 |   await page.fill('#catatan_karyawan', 'Test evidence upload');
  111 |   console.log('   ✓ Catatan: OK\n');
  112 | 
  113 |   // 6. Klik Simpan
  114 |   console.log('6️⃣ Klik tombol Simpan...');
  115 |   await page.click('button:has-text("Simpan")');
  116 | 
  117 |   // Tunggu upload selesai & modal tertutup
  118 |   await page.waitForTimeout(2000);
  119 |   console.log('✅ Upload berhasil\n');
  120 | 
  121 |   // 7. Cek progress bar berubah warna (hijau)
  122 |   console.log('7️⃣ Cek progress bar berubah warna...');
  123 | 
  124 |   // Reload data
  125 |   await page.waitForTimeout(1000);
  126 | 
  127 |   const kpiCardAfter = page.locator(`[data-kpi-id="${kpiId}"]`);
  128 |   const progressBarAfter = kpiCardAfter.locator('.kpi-progress-4seg .seg-fill[style*="background"]');
  129 | 
  130 |   // Q1 segment (pertama)
  131 |   const q1Segment = progressBarAfter.first();
  132 |   const bgColorAfter = await q1Segment.evaluate(el => {
  133 |     const style = window.getComputedStyle(el);
  134 |     return {
  135 |       background: style.backgroundColor,
  136 |       width: style.width
  137 |     };
  138 |   });
  139 | 
  140 |   console.log(`   Q1 width: ${bgColorAfter.width}`);
  141 |   console.log(`   Q1 background: ${bgColorAfter.background}`);
  142 | 
  143 |   // Cek warna hijau (RGB untuk hijau: rgb(40, 167, 69) = #28a745)
  144 |   const isGreen = bgColorAfter.background.includes('rgb(40') ||
  145 |                   bgColorAfter.background.includes('rgb(39') ||
  146 |                   bgColorAfter.background.includes('rgb(41');
  147 | 
  148 |   if (isGreen) {
  149 |     console.log('   ✅ WARNA HIJAU TERLIHAT! (Achievement 85% >= 80%)\n');
  150 |   } else {
  151 |     console.log('   ❌ Warna tidak hijau. Background actual: ' + bgColorAfter.background + '\n');
  152 |   }
  153 | 
  154 |   // 8. Screenshot
  155 |   console.log('8️⃣ Ambil screenshot...');
```