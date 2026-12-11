<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\PilihanPenilaiSoftComp;
use Illuminate\Console\Command;

class IsiPilihanSetaraSoftComp extends Command
{
    protected $signature = 'softcomp:isi-pilihan-setara {periode : Tahun periode} {--dry-run : Hanya tampilkan, tidak menyimpan}';

    protected $description = 'Isi otomatis pilihan (maks 3) penilai Soft Comp untuk Staf Utama / SPM / Staf Madya yang pilihannya masih kosong';

    public function handle(PilihanPenilaiSoftComp $pilihan): int
    {
        $periode = (int) $this->argument('periode');
        $dryRun = (bool) $this->option('dry-run');

        $orang = User::where('aktif', true)->where('akses', '!=', 'admin')->get()
            ->filter(fn (User $u) => preg_match('/^(?:Pjs?\.\s*)?(SPM|Staff?\s+(Utama|Madya))\b/i', (string) $u->jabatan))
            ->sortBy('nama');

        $baris = [];
        foreach ($orang as $u) {
            $dipilih = [];
            $butuh = $pilihan->sisa($u, $periode);

            // Aturan perebutan (maks 3 penilai masuk per orang) dijaga PilihanPenilaiSoftComp::pilih().
            for ($i = 0; $i < $butuh && ! $dryRun; $i++) {
                $calon = $pilihan->kandidatSesamaLevel($u, $periode);
                if ($calon->isEmpty()) {
                    $calon = $pilihan->kandidat($u, $periode);
                }
                $target = $calon->shuffle()->first(fn (User $c) => $pilihan->pilih($u, $c->nik, $periode) === null);
                if (! $target) {
                    break;
                }
                $dipilih[] = $target->nama;
            }

            $baris[] = [$u->nik, $u->nama, $u->jabatan, $butuh, $dryRun ? '-' : count($dipilih), implode(', ', $dipilih)];
        }

        $this->table(['NIK', 'Nama', 'Jabatan', 'Butuh', 'Terisi', 'Dipilih'], $baris);
        $this->info($dryRun ? 'Dry run selesai, tidak ada perubahan.' : 'Selesai.');

        return self::SUCCESS;
    }
}
