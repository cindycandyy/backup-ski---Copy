<?php

namespace App\Console\Commands;

use App\Models\AtasanKaryawan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Isi data awal atasan_karyawan sekali-jalan, mengikuti bagan SK Struktur Organisasi PT
 * Petrosida Gresik (bukan tebakan generik dari urutan jabatan semata) -- dikonfirmasi
 * langsung oleh pembimbing:
 *
 *   urutan 1 (Direktur Utama)         -> tidak punya atasan
 *   urutan 2 (SVP)                    -> atasan = Direktur di direktorat yang sama
 *                                         (di Direktorat Utama, langsung Direktur Utama)
 *   urutan 3 (VP/AVP)                 -> atasan = SVP di departemen yang sama
 *   urutan 4 (Staf Utama Direktorat)  -> atasan = Direktur di direktorat yang sama
 *   urutan 5-9 (Staf/Pelaksana)       -> atasan = SVP di departemen yang sama
 *
 * Kalau departemen tidak punya SVP sama sekali (mis. "SPM Penagihan Piutang Macet",
 * "Diperbantukan PT Yasida Makmur Abadi" -- departemen tanpa jenjang SVP), atasan1 langsung
 * lompat ke Direktur/Direktur Utama direktoratnya -- sesuai instruksi "kalau gaada atasan 1,
 * langsung ke atasan atasnya gpp".
 *
 * "Atasan 2" BUKAN kolom terpisah -- tabel atasan_karyawan flat, cuma 1 atasan langsung per
 * baris. Alur approval 2 tingkat (Atasan 1 -> Atasan 2 -> Admin) berjalan krn atasan dari
 * atasan juga tercatat sbg baris tersendiri (mis. VP -> atasan1=SVP, dan SVP sendiri punya
 * baris -> atasan1=Direktur) -- rantai itu yang dibaca proses approval, bukan 2 kolom di 1 baris.
 */
class GenerateAtasanStruktur extends Command
{
    protected $signature = 'atasan:generate-struktur
        {--dry-run : Tampilkan ringkasan tanpa menyimpan apa pun}';

    protected $description = 'Isi data awal atasan_karyawan mengikuti bagan SK Struktur Organisasi (Direktur > SVP > VP > Staf)';

    public function handle(): int
    {
        $periode = (int) Setting::get('periode_aktif', (string) now()->year);

        $karyawan = User::where('aktif', true)->where('akses', '!=', 'admin')
            ->with('jabatanRef:id,urutan', 'departemenRef:id,nama,direktorat_id')
            ->get(['nik', 'nama', 'departemen_id', 'jabatan_id']);

        $tanpaJabatanOrDept = $karyawan->filter(fn (User $u) => ! $u->jabatanRef || ! $u->departemenRef);
        if ($tanpaJabatanOrDept->isNotEmpty()) {
            $this->warn('Dilewati (tidak punya jabatan/departemen): '.$tanpaJabatanOrDept->pluck('nik')->implode(', '));
        }

        $karyawan = $karyawan->filter(fn (User $u) => $u->jabatanRef && $u->departemenRef)->values();

        $direktur = $karyawan
            ->filter(fn (User $u) => $u->jabatanRef->urutan === 1)
            ->keyBy(fn (User $u) => $u->departemenRef->direktorat_id);

        $svpByDept = $karyawan
            ->filter(fn (User $u) => $u->jabatanRef->urutan === 2)
            ->keyBy('departemen_id');

        $sudahAda = AtasanKaryawan::where('periode', $periode)->pluck('karyawan_nik')->flip();

        $baris = [];
        $tanpaAtasan = [];

        foreach ($karyawan as $u) {
            $urutan = $u->jabatanRef->urutan;
            $direktoratId = $u->departemenRef->direktorat_id;

            if ($urutan === 1) {
                continue; // Direktur Utama/Direktur: puncak, tidak punya atasan
            }

            $atasanNik = null;

            if ($urutan === 2 || $urutan === 4) {
                // SVP dan Staf Utama Direktorat -> atasan = Direktur direktorat yang sama
                $atasanNik = $direktur->get($direktoratId)?->nik;
            } else {
                // VP/AVP (3) dan Staf/Pelaksana (5-9) -> atasan = SVP departemen yang sama
                $svp = $svpByDept->get($u->departemen_id);

                if ($svp && $svp->nik !== $u->nik) {
                    $atasanNik = $svp->nik;
                } else {
                    // Departemen tanpa SVP (mis. SPM Penagihan Piutang Macet) -> lompat ke Direktur
                    $atasanNik = $direktur->get($direktoratId)?->nik;
                }
            }

            if ($atasanNik === null || $atasanNik === $u->nik) {
                $tanpaAtasan[] = $u->nik.' ('.$u->nama.')';

                continue;
            }

            if (isset($sudahAda[$u->nik])) {
                continue; // sudah ada assignment periode ini, tidak ditimpa
            }

            $baris[] = ['atasan_nik' => $atasanNik, 'karyawan_nik' => $u->nik, 'periode' => $periode];
        }

        if ($tanpaAtasan !== []) {
            $this->warn('Tidak dapat atasan (cek manual): '.implode(', ', $tanpaAtasan));
        }

        $this->info(count($baris).' baris atasan_karyawan akan ditambahkan utk periode '.$periode.'.');

        if ($this->option('dry-run')) {
            $this->info('Dry run selesai, tidak ada yang disimpan.');

            return self::SUCCESS;
        }

        if ($baris === []) {
            $this->info('Tidak ada baris baru untuk disimpan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($baris) {
            foreach (array_chunk($baris, 500) as $chunk) {
                AtasanKaryawan::insert($chunk);
            }
        });

        $this->info('Selesai: '.count($baris).' baris atasan_karyawan tersimpan.');

        return self::SUCCESS;
    }
}
