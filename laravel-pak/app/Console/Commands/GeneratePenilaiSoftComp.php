<?php

namespace App\Console\Commands;

use App\Models\AtasanKaryawan;
use App\Models\PenilaiSoftComp;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Tugaskan maksimal 5 penilai wajib per karyawan (bawahan langsung terlebih dahulu untuk atasan,
 * lalu rekan satu departemen), menyisakan 3 slot untuk pilihan lintas departemen.
 */
class GeneratePenilaiSoftComp extends Command
{
    protected $signature = 'softcomp:generate-penilai {periode : Tahun periode} {--dry-run}';

    protected $description = 'Tugaskan maksimal 5 penilai wajib (bawahan & rekan satu unit) per karyawan (3 sisanya dipilih sendiri)';

    private const JATAH_WAJIB = 5;

    public function handle(): int
    {
        $periode = (int) $this->argument('periode');

        if (PenilaiSoftComp::where('periode', $periode)->exists()) {
            $this->error("Periode {$periode} sudah punya assignment.");

            return self::FAILURE;
        }

        $pegawai = User::where('aktif', true)
            ->where('akses', '!=', 'admin')
            ->get(['nik', 'departemen_id', 'jabatan'])
            ->keyBy('nik');

        // Direksi hanya boleh dinilai sesama direksi, bukan oleh staf/bawahan.
        $boleh = fn (string $penilaiNik, string $targetNik): bool => ! User::jabatanAdalahDireksi($pegawai[$targetNik]->jabatan)
            || User::jabatanAdalahDireksi($pegawai[$penilaiNik]->jabatan);

        /** @var array<string, list<string>> nik yang dinilai => daftar nik penilai wajib */
        $penilaiUntuk = [];
        /** @var array<string, list<string>> nik penilai => daftar nik yang wajib dinilai */
        $tugasPenilai = [];

        foreach ($pegawai as $u) {
            $penilaiUntuk[$u->nik] = [];
            $tugasPenilai[$u->nik] = [];
        }

        // 1. Atasan langsung wajib menilai bawahannya (acak, maks 5, load<5).
        $bawahanPerAtasan = AtasanKaryawan::where('periode', $periode)
            ->get(['atasan_nik', 'karyawan_nik'])
            ->groupBy('atasan_nik');

        foreach ($bawahanPerAtasan->keys()->shuffle() as $rawAtasanNik) {
            $atasanNik = (string) $rawAtasanNik;
            if (! $pegawai->has($atasanNik)) {
                continue;
            }

            $kandidatBawahan = $bawahanPerAtasan->get($rawAtasanNik)
                ->pluck('karyawan_nik')
                ->unique()
                ->filter(fn (string $subNik) => $subNik !== $atasanNik
                    && $pegawai->has($subNik)
                    && $boleh($atasanNik, $subNik)
                    && count($penilaiUntuk[$subNik]) < self::JATAH_WAJIB
                    && ! in_array($atasanNik, $penilaiUntuk[$subNik], true))
                ->shuffle()
                ->take(self::JATAH_WAJIB - count($tugasPenilai[$atasanNik]));

            foreach ($kandidatBawahan as $subNik) {
                $penilaiUntuk[$subNik][] = $atasanNik;
                $tugasPenilai[$atasanNik][] = $subNik;
            }
        }

        // 2. Penuhi sisa tugas wajib sampai 5 dengan rekan satu departemen (beban terendah dulu, seri diacak).
        $rekanPerDept = $pegawai->whereNotNull('departemen_id')->groupBy('departemen_id');

        foreach ($pegawai->values()->shuffle() as $penilai) {
            $penilaiNik = $penilai->nik;
            if ($penilai->departemen_id === null) {
                continue;
            }

            $rekanDept = $rekanPerDept->get($penilai->departemen_id, collect());

            while (count($tugasPenilai[$penilaiNik]) < self::JATAH_WAJIB) {
                $kandidat = $rekanDept->filter(fn (User $u) => $u->nik !== $penilaiNik
                    && $boleh($penilaiNik, $u->nik)
                    && ! in_array($u->nik, $tugasPenilai[$penilaiNik], true)
                    && count($penilaiUntuk[$u->nik]) < self::JATAH_WAJIB);

                if ($kandidat->isEmpty()) {
                    break;
                }

                $minLoad = $kandidat->min(fn (User $u) => count($penilaiUntuk[$u->nik]));
                $terpilih = $kandidat->filter(fn (User $u) => count($penilaiUntuk[$u->nik]) === $minLoad)->random();

                $penilaiUntuk[$terpilih->nik][] = $penilaiNik;
                $tugasPenilai[$penilaiNik][] = $terpilih->nik;
            }
        }

        $rows = [];
        foreach ($pegawai as $u) {
            $row = ['nik' => $u->nik, 'periode' => $periode];
            foreach (PenilaiSoftComp::SLOT_KEYS as $i => $key) {
                $row[$key] = $penilaiUntuk[$u->nik][$i] ?? null;
            }
            $rows[] = $row;
        }

        if (! $this->option('dry-run')) {
            DB::transaction(fn () => collect($rows)->each(fn ($r) => PenilaiSoftComp::create($r)));
        }

        $kurangDariLima = collect($tugasPenilai)->filter(fn (array $list) => count($list) < self::JATAH_WAJIB)->count();

        $this->info(count($rows).' assignment '.($this->option('dry-run') ? 'akan dibuat.' : 'tersimpan.'));
        $this->info("{$kurangDariLima} penilai mendapat kurang dari ".self::JATAH_WAJIB.' tugas wajib.');

        return self::SUCCESS;
    }
}
