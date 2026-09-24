import { execFile } from 'node:child_process';
import { promisify } from 'node:util';

const execFileAsync = promisify(execFile);

// Memanggil Artisan command `test:seed-kpi-e2e` (app/Console/Commands/SeedKpiUjiE2e.php)
// supaya precondition data ditulis lewat Eloquent asli -- ikut default value/cast model,
// bukan raw insert yang gampang meleset dari skema.
async function seed(args) {
  const laravelRoot = process.env.E2E_LARAVEL_ROOT || process.cwd();
  const { stdout } = await execFileAsync('php', ['artisan', 'test:seed-kpi-e2e', ...args], {
    cwd: laravelRoot,
  });
  return stdout.trim();
}

export async function seedKpi(nik, statusApproval, periode = new Date().getFullYear()) {
  return seed(['kpi', nik, statusApproval, `--periode=${periode}`]);
}

export async function seedCapaian(nik, statusPenilaian, periode = new Date().getFullYear()) {
  return seed(['capaian', nik, statusPenilaian, `--periode=${periode}`]);
}
