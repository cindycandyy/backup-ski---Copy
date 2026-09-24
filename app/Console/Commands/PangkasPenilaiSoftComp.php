<?php

namespace App\Console\Commands;

use App\Models\PenilaianSoftComp;
use App\Models\PenilaiSoftComp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Sekali-jalan: turunkan cap "1 NIK maksimal jadi penilai N kali per periode" dari nilai lama
 * ke nilai baru (lihat SimpanPenilaiSoftCompRequest::MAX_JADI_PENILAI) utk data yang SUDAH
 * ter-generate sebelum cap diturunkan. Cap baru cuma menjaga assignment BARU, tidak otomatis
 * membersihkan yang lama -- makanya perlu command terpisah ini, dijalankan manual sekali.
 *
 * Slot yang melebihi cap dicopot (diset null), BUKAN diisi ulang otomatis dgn kandidat lain --
 * supaya tidak menambah assignment baru yang belum diverifikasi manusia. Baris yang penilainya
 * sudah py progress (ada sesi PenilaianSoftComp, entah draft atau final) TIDAK PERNAH disentuh
 * sama sekali, walau ikut menghitung ke total assignment penilai itu -- prioritas menjaga data
 * progress nyata di atas ketatnya cap.
 */
class PangkasPenilaiSoftComp extends Command
{
    protected $signature = 'softcomp:pangkas-penilai
        {periode : Tahun periode (mis. 2026)}
        {--max=8 : Batas maksimum baru jadi-penilai per NIK}
        {--dry-run : Tampilkan ringkasan tanpa menyimpan apa pun}';

    protected $description = 'Copot slot penilai Soft Comp yang melebihi cap baru, tanpa menyentuh baris yang sudah ada progress penilaian';

    public function handle(): int
    {
        $periode = (int) $this->argument('periode');
        $maxBaru = (int) $this->option('max');

        $rows = PenilaiSoftComp::where('periode', $periode)->get();

        if ($rows->isEmpty()) {
            $this->info("Tidak ada data PenilaiSoftComp utk periode {$periode}.");

            return self::SUCCESS;
        }

        $adaProgress = PenilaianSoftComp::where('periode', $periode)
            ->get(['nikpenilai', 'nik'])
            ->map(fn (PenilaianSoftComp $s) => $s->nikpenilai.'|'.$s->nik)
            ->flip();

        // Hitung total assignment per penilai, urut baris supaya pemangkasan konsisten (deterministik).
        $hitung = [];
        foreach ($rows as $row) {
            foreach (PenilaiSoftComp::SLOT_KEYS as $slot) {
                if ($row->{$slot}) {
                    $hitung[$row->{$slot}] = ($hitung[$row->{$slot}] ?? 0) + 1;
                }
            }
        }

        $rencana = []; // ['row_id' => ['slot' => null, ...]]
        $dilewati = [];

        foreach ($rows as $row) {
            foreach (PenilaiSoftComp::SLOT_KEYS as $slot) {
                $nikPenilai = $row->{$slot};

                if (! $nikPenilai || ($hitung[$nikPenilai] ?? 0) <= $maxBaru) {
                    continue;
                }

                $kunci = $nikPenilai.'|'.$row->nik;

                if (isset($adaProgress[$kunci])) {
                    $dilewati[] = "{$nikPenilai} -> {$row->nik} (sudah ada progress, dilewati)";

                    continue;
                }

                $rencana[$row->id][$slot] = null;
                $hitung[$nikPenilai]--;
            }
        }

        $totalSlotDipangkas = collect($rencana)->sum(fn ($slots) => count($slots));

        $this->info("Periode {$periode}: {$totalSlotDipangkas} slot akan dikosongkan dari ".count($rencana).' baris, menurunkan cap ke '.$maxBaru.'x.');

        if ($dilewati !== []) {
            $this->warn('Dilewati krn sudah ada progress penilaian (tidak disentuh): '.count($dilewati).' slot.');
            foreach ($dilewati as $d) {
                $this->line('  - '.$d);
            }
        }

        $masihLebih = collect($hitung)->filter(fn ($jml) => $jml > $maxBaru);
        if ($masihLebih->isNotEmpty()) {
            $this->warn('Setelah dipangkas, masih ada penilai di atas cap krn baris terkait sudah ada progress: ');
            foreach ($masihLebih as $nik => $jml) {
                $this->line("  - {$nik}: {$jml}x");
            }
        }

        if ($this->option('dry-run')) {
            $this->info('Dry run selesai, tidak ada yang disimpan.');

            return self::SUCCESS;
        }

        if ($rencana === []) {
            $this->info('Tidak ada slot yang perlu dipangkas.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($rencana) {
            foreach ($rencana as $rowId => $slots) {
                PenilaiSoftComp::whereKey($rowId)->update($slots);
            }
        });

        $this->info("Selesai: {$totalSlotDipangkas} slot dikosongkan.");

        return self::SUCCESS;
    }
}
