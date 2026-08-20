<?php

namespace App\Console\Commands;

use App\Models\AtasanKaryawan;
use App\Models\KenalKaryawan;
use App\Models\PenilaiSoftComp;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Usulan awal (draft) assignment penilai Soft Comp per periode, dari relasi atasan +
 * kesamaan departemen + KenalKaryawan::kenal(). Bukan hasil final -- admin tetap bisa edit
 * manual lewat UI PenilaiSoftComp sesudahnya. Kandidat yang sudah kena cap 10x jadi penilai
 * di periode ini (lihat SimpanPenilaiSoftCompRequest::MAX_JADI_PENILAI) dilewati.
 */
class GeneratePenilaiSoftComp extends Command
{
    protected $signature = 'softcomp:generate-penilai
        {periode : Tahun periode (mis. 2026)}
        {--dry-run : Tampilkan ringkasan tanpa menyimpan apa pun}';

    protected $description = 'Generate usulan awal assignment penilai Soft Comp (maks 8 slot) per karyawan untuk 1 periode';

    private const MAX_SLOT = 8;

    private const MAX_JADI_PENILAI = 10;

    /** @var array<string, int> nik => berapa kali sudah jadi penilai di periode ini (di seluruh assignment, termasuk yg sudah ada sebelumnya) */
    private array $hitungPenilai = [];

    public function handle(): int
    {
        $periode = (int) $this->argument('periode');

        $karyawan = User::where('aktif', true)->orderBy('nama')->get(['nik', 'nama', 'departemen_id']);

        if ($karyawan->isEmpty()) {
            $this->error('Tidak ada karyawan aktif.');

            return self::FAILURE;
        }

        $sudahAda = PenilaiSoftComp::where('periode', $periode)->pluck('nik')->all();
        $target = $karyawan->reject(fn (User $u) => in_array($u->nik, $sudahAda, true));

        $this->initHitungPenilai($periode);

        $usulan = [];
        $ringkasanKurang = [];

        foreach ($target as $u) {
            $slot = $this->pilihPenilai($u, $karyawan);

            foreach ($slot as $nikPenilai) {
                $this->hitungPenilai[$nikPenilai] = ($this->hitungPenilai[$nikPenilai] ?? 0) + 1;
            }

            $usulan[] = ['nik' => $u->nik, 'nama' => $u->nama, 'slot' => $slot];

            if (count($slot) < self::MAX_SLOT) {
                $ringkasanKurang[] = $u->nama.' ('.$u->nik.'): '.count($slot).'/'.self::MAX_SLOT.' penilai';
            }
        }

        $this->info(count($usulan).' karyawan diproses ('.count($sudahAda).' sudah punya assignment, dilewati).');

        $penuh = collect($usulan)->filter(fn ($u) => count($u['slot']) === self::MAX_SLOT)->count();
        $this->info("{$penuh} karyawan dapat ".self::MAX_SLOT." penilai penuh, ".count($ringkasanKurang)." kurang dari itu.");

        if (! empty($ringkasanKurang)) {
            $this->warn('Karyawan dengan penilai belum penuh (perlu dilengkapi manual via UI Assignment Penilai):');
            foreach ($ringkasanKurang as $baris) {
                $this->line('  - '.$baris);
            }
        }

        if ($this->option('dry-run')) {
            $this->info('Dry run selesai, tidak ada yang disimpan.');

            return self::SUCCESS;
        }

        if (empty($usulan)) {
            $this->info('Tidak ada assignment baru untuk disimpan.');

            return self::SUCCESS;
        }

        if (! $this->confirm('Simpan usulan ini sbg PenilaiSoftComp (draft, bisa diedit admin nanti)?', true)) {
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($usulan, $periode) {
            foreach ($usulan as $u) {
                $data = ['nik' => $u['nik'], 'periode' => $periode];
                foreach (PenilaiSoftComp::SLOT_KEYS as $i => $key) {
                    $data[$key] = $u['slot'][$i] ?? null;
                }
                PenilaiSoftComp::create($data);
            }
        });

        $this->info('Selesai: '.count($usulan).' assignment penilai tersimpan sbg draft.');

        return self::SUCCESS;
    }

    private function initHitungPenilai(int $periode): void
    {
        $existing = PenilaiSoftComp::where('periode', $periode)->get(PenilaiSoftComp::SLOT_KEYS);

        foreach ($existing as $row) {
            foreach (PenilaiSoftComp::SLOT_KEYS as $key) {
                if ($row->{$key}) {
                    $this->hitungPenilai[$row->{$key}] = ($this->hitungPenilai[$row->{$key}] ?? 0) + 1;
                }
            }
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, User>  $semuaKaryawan
     * @return array<int, string>
     */
    private function pilihPenilai(User $target, \Illuminate\Support\Collection $semuaKaryawan): array
    {
        $slot = [];

        $atasan = AtasanKaryawan::where('karyawan_nik', $target->nik)->pluck('atasan_nik');
        foreach ($atasan as $nikAtasan) {
            if ($nikAtasan !== $target->nik) {
                $slot[] = $nikAtasan;
            }
        }

        $rekanSatuDept = $semuaKaryawan
            ->where('departemen_id', $target->departemen_id)
            ->where('nik', '!=', $target->nik)
            ->pluck('nik');

        $kandidatLain = $semuaKaryawan
            ->where('nik', '!=', $target->nik)
            ->whereNotIn('nik', $rekanSatuDept)
            ->pluck('nik');

        foreach ([$rekanSatuDept, $kandidatLain] as $kumpulan) {
            foreach ($kumpulan as $nikKandidat) {
                if (count($slot) >= self::MAX_SLOT) {
                    break 2;
                }

                if (in_array($nikKandidat, $slot, true)) {
                    continue;
                }

                if (($this->hitungPenilai[$nikKandidat] ?? 0) >= self::MAX_JADI_PENILAI) {
                    continue;
                }

                if (! KenalKaryawan::kenal($target->nik, $nikKandidat)) {
                    continue;
                }

                $slot[] = $nikKandidat;
            }
        }

        return array_slice($slot, 0, self::MAX_SLOT);
    }
}
