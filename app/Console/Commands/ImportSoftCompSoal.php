<?php

namespace App\Console\Commands;

use App\Models\JawabanSoftComp;
use App\Models\SoalSoftComp;
use App\Models\TipeSoftComp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Import soal + jawaban Soft Competency (KKJ) dari CSV, kalau ada revisi/tambahan soal
 * di masa depan -- 21 soal asli produksi sekarang sudah masuk langsung lewat
 * SoftCompMasterSeeder (dari db_nilai_data.sql). Command ini dipertahankan utk skenario
 * update/tambahan soal berikutnya tanpa perlu edit seeder manual.
 *
 * Format CSV (header wajib, urutan kolom bebas):
 *   kategori, urutan_kategori, kompetensi, deskripsi, urutan_soal,
 *   jawab_5, jawab_4, jawab_3, jawab_2, jawab_1, jawab_0
 * (jawab_N = teks jawaban utk bobot N; skala 0-5, 5 = tertinggi -- dikonfirmasi dari
 * data produksi asli: seluruh 21 soal KKJ punya tepat 6 opsi jawaban bobot 0-5)
 *
 * Idempotent: kategori/soal dicocokkan by nama+kompetensi lalu di-update kalau sudah
 * ada (updateOrCreate), aman dijalankan berkali-kali kalau CSV direvisi.
 *
 * TIDAK menangani variasi jawaban per-departemen (kolom `iddep` di tabel `jawaban`
 * legacy) -- diverifikasi SELALU 1 di 126 baris data produksi asli, tidak pernah
 * bervariasi. Skema JawabanSoftComp sekarang cuma 1 set 6 opsi global per soal.
 */
class ImportSoftCompSoal extends Command
{
    protected $signature = 'soft-comp:import-soal
        {file : Path ke file CSV}
        {--dry-run : Tampilkan ringkasan tanpa menyimpan apa pun}';

    protected $description = 'Import soal & jawaban Soft Competency (KKJ) dari CSV ke tipe_soft_comp/soal_soft_comp/jawaban_soft_comp';

    public function handle(): int
    {
        $path = $this->argument('file');

        if (! is_readable($path)) {
            $this->error("File tidak ditemukan atau tidak bisa dibaca: {$path}");

            return self::FAILURE;
        }

        $baris = $this->bacaCsv($path);

        if ($baris->isEmpty()) {
            $this->error('CSV kosong atau format header tidak sesuai.');

            return self::FAILURE;
        }

        $error = $this->validasi($baris);

        if ($error->isNotEmpty()) {
            $this->error('CSV tidak valid, ditemukan '.$error->count().' baris bermasalah:');
            $error->each(fn (string $pesan) => $this->line("  - {$pesan}"));

            return self::FAILURE;
        }

        $this->tampilkanRingkasan($baris);

        if ($this->option('dry-run')) {
            $this->info('Dry run selesai, tidak ada yang disimpan.');

            return self::SUCCESS;
        }

        if (! $this->confirm('Lanjutkan import ke database?', true)) {
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        DB::transaction(fn () => $this->simpan($baris));

        $this->info('Import selesai: '.$baris->pluck('kategori')->unique()->count().' kategori, '.$baris->count().' soal.');

        return self::SUCCESS;
    }

    /**
     * @return \Illuminate\Support\Collection<int, array<string, string>>
     */
    private function bacaCsv(string $path): \Illuminate\Support\Collection
    {
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);

        if ($header === false) {
            fclose($handle);

            return collect();
        }

        $header = array_map('trim', $header);
        $baris = collect();

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) === 1 && trim($row[0]) === '') {
                continue; // baris kosong di akhir file
            }

            $baris->push(array_combine($header, array_map('trim', $row)));
        }

        fclose($handle);

        return $baris;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, string>>  $baris
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function validasi(\Illuminate\Support\Collection $baris): \Illuminate\Support\Collection
    {
        $kolomWajib = ['kategori', 'urutan_kategori', 'kompetensi', 'deskripsi', 'urutan_soal', 'jawab_5', 'jawab_4', 'jawab_3', 'jawab_2', 'jawab_1', 'jawab_0'];
        $error = collect();

        $baris->each(function (array $row, int $i) use ($kolomWajib, $error) {
            $baris = $i + 2; // +1 utk 0-index, +1 utk baris header

            foreach ($kolomWajib as $kolom) {
                if (! array_key_exists($kolom, $row) || $row[$kolom] === '') {
                    $error->push("Baris {$baris}: kolom '{$kolom}' kosong atau tidak ada.");
                }
            }
        });

        return $error;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, string>>  $baris
     */
    private function tampilkanRingkasan(\Illuminate\Support\Collection $baris): void
    {
        $this->table(
            ['Kategori', 'Kompetensi', 'Soal (ringkas)'],
            $baris->map(fn (array $r) => [
                $r['kategori'],
                $r['kompetensi'],
                mb_strimwidth($r['deskripsi'], 0, 60, '...'),
            ])
        );
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, string>>  $baris
     */
    private function simpan(\Illuminate\Support\Collection $baris): void
    {
        $tipeCache = [];

        foreach ($baris as $row) {
            $tipe = $tipeCache[$row['kategori']] ??= TipeSoftComp::updateOrCreate(
                ['nama' => $row['kategori']],
                ['urutan' => (int) $row['urutan_kategori']]
            );

            $soal = SoalSoftComp::updateOrCreate(
                ['tipe_soft_comp_id' => $tipe->id, 'kompetensi' => $row['kompetensi']],
                ['deskripsi' => $row['deskripsi'], 'urutan' => (int) $row['urutan_soal']]
            );

            foreach ([5, 4, 3, 2, 1, 0] as $bobot) {
                JawabanSoftComp::updateOrCreate(
                    ['soal_soft_comp_id' => $soal->id, 'bobot' => $bobot],
                    ['jawaban' => $row["jawab_{$bobot}"], 'nourut' => 6 - $bobot]
                );
            }
        }
    }
}
