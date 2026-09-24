import { defineConfig, devices } from '@playwright/test';
import { defineBddConfig } from 'playwright-bdd';

const testDir = defineBddConfig({
  features: 'tests/e2e/features/**/*.feature',
  steps: 'tests/e2e/steps/**/*.js',
  outputDir: 'tests/e2e/.bdd-gen',
});

export default defineConfig({
  testDir,
  fullyParallel: false, // alur approval bergantung urutan (ajukan -> approve -> upload -> nilai)
  // retries: 1 selalu (bukan cuma CI) -- `php artisan serve` (dev server single-threaded)
  // kadang nyangkut/timeout di tengah run panjang berturut-turut, bukan bug di step test.
  // Lihat README.md bagian "Stabilitas run" untuk detail & alternatif server yang lebih tahan beban.
  retries: 1,
  reporter: [
    ['html', { outputFolder: 'tests/e2e/report', open: 'never' }],
    ['list'],
  ],
  use: {
    baseURL: process.env.E2E_BASE_URL || 'http://localhost:8000',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
  },
  projects: [
    { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
  ],
});
