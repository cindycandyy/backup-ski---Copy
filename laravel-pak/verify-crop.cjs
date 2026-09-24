const { chromium } = require('playwright');
const path = require('path');

(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const consoleErrors = [];
  page.on('console', (msg) => {
    if (msg.type() === 'error') consoleErrors.push(msg.text());
  });
  page.on('pageerror', (err) => consoleErrors.push('pageerror: ' + err.message));

  // Login
  await page.goto('http://localhost:8000/login');
  await page.fill('#nik', 'TP07203');
  await page.fill('#password', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL((url) => !url.pathname.startsWith('/login'));

  // Go to profile
  await page.goto('http://localhost:8000/profile');
  await page.waitForSelector('#foto_input');

  // Select file -> should trigger modal open automatically
  await page.setInputFiles('#foto_input', path.join(__dirname, 'test-foto.png'));
  await page.waitForSelector('#modalEditFoto.modal', { state: 'visible', timeout: 5000 });
  await page.screenshot({ path: path.join(__dirname, '01-modal-open.png') });

  // Check cropper actually initialized (canvas or cropper elements present)
  const cropperExists = await page.evaluate(() => {
    const img = document.getElementById('foto_crop_target');
    return !!(img && img._cropper);
  });
  console.log('Cropper initialized:', cropperExists);

  // Move zoom slider
  await page.fill('#foto_zoom', '50');
  await page.dispatchEvent('#foto_zoom', 'input');
  await page.waitForTimeout(300);
  await page.screenshot({ path: path.join(__dirname, '02-after-zoom.png') });

  // Click Putar (rotate)
  await page.click('button:has-text("Putar")');
  await page.waitForTimeout(300);
  await page.screenshot({ path: path.join(__dirname, '03-after-rotate.png') });

  // Click "Pakai Foto Ini"
  await page.click('button:has-text("Pakai Foto Ini")');
  await page.waitForSelector('#modalEditFoto.modal[style*="display: none"], #modalEditFoto:not(.modal-open)', { timeout: 5000 }).catch(() => {});
  await page.waitForTimeout(500);

  const modalStillOpenVisibly = await page.evaluate(() => {
    const el = document.getElementById('modalEditFoto');
    const style = window.getComputedStyle(el);
    return style.display !== 'none' && style.visibility !== 'hidden' && el.offsetParent !== null;
  });
  console.log('Modal still visibly open after Pakai Foto Ini:', modalStillOpenVisibly);

  const previewSrc = await page.getAttribute('#foto_preview', 'src');
  console.log('Preview src after crop:', previewSrc ? previewSrc.substring(0, 60) + '...' : null);

  const fileInputHasFile = await page.evaluate(() => {
    const input = document.getElementById('foto_input');
    return input.files.length > 0 ? input.files[0].name + ' (' + input.files[0].size + ' bytes)' : null;
  });
  console.log('File input after crop:', fileInputHasFile);

  await page.screenshot({ path: path.join(__dirname, '04-after-save.png') });

  console.log('Console/page errors:', consoleErrors.length ? consoleErrors : 'none');

  await browser.close();
})().catch((err) => {
  console.error('SCRIPT FAILED:', err);
  process.exit(1);
});
