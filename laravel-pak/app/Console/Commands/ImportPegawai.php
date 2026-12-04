<?php

namespace App\Console\Commands;

use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Import data pegawai asli dari CSV (Nama, NIK, Jabatan, Unit Kerja) ke Departemen/Jabatan/User.
 * Sumber: export HR "Data Karyawan" -- kolom personal (tempat/tgl lahir, pendidikan, agama)
 * sengaja TIDAK diimport, di luar kebutuhan sistem penilaian kinerja.
 *
 * Kontrak field User mengikuti SpiRealDataSeeder::buatUser() persis: kolom legacy string
 * (jabatan/departemen/iddep) DAN kolom FK (jabatan_id/departemen_id) harus terisi sinkron.
 *
 * `jabatan.urutan` (1=paling senior, wajib diisi, tidak ada logika otomatis di codebase --
 * lihat StandarSoftComp.php:57-59, sengaja menolak tebak-tebakan dari teks jabatan) DITENTUKAN
 * di sini lewat mapping kata kunci eksplisit, dikonfirmasi user dari pola jabatan yang ada di
 * data nyata. Jabatan yang tidak cocok satu pun keyword tetap disimpan (urutan default paling
 * junior) tapi DILAPORKAN sbg warning -- supaya tidak diam-diam salah, admin bisa koreksi manual.
 */
class ImportPegawai extends Command
{
    protected $signature = 'import:pegawai
        {file : Path ke file CSV (kolom: nama,nik,jabatan,unit_kerja)}
        {--dry-run : Tampilkan ringkasan tanpa menyimpan apa pun}';

    protected $description = 'Import data pegawai (Nama/NIK/Jabatan/Unit Kerja) dari CSV ke Departemen/Jabatan/User';

    /** Prefix status jabatan (Pejabat Sementara) -- diabaikan saat deteksi jenjang, bukan level beda. */
    private const PREFIX_DIABAIKAN = ['Pjs. ', 'Pj. '];

    /**
     * Kata kunci -> urutan (1=paling senior). Dicek berurutan dari atas, keyword pertama yang
     * cocok (via str_starts_with atau str_contains) menentukan urutan baris tsb.
     */
    private const MAPPING_URUTAN = [
        1 => ['Direktur Utama', 'Direktur '],
        2 => ['SVP '],
        3 => ['VP ', 'AVP '],
        4 => ['Staf Utama', 'SPM '],
        5 => ['Staf Madya', 'Kepala Satuan'],
        6 => ['Staf Muda'],
        7 => ['Staf Pemula'],
        8 => ['Pelaksana Satu'],
        9 => ['Pelaksana Muda'],
    ];

    /** Dipakai kalau tidak ada keyword yang cocok -- tetap tersimpan, tapi dilaporkan sbg warning. */
    private const URUTAN_DEFAULT = 9;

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

        $baris = $baris->map(function (array $row) {
            [$urutan, $terdeteksi] = $this->deteksiUrutan($row['jabatan']);
            $row['urutan'] = $urutan;
            $row['urutan_terdeteksi'] = $terdeteksi;

            return $row;
        });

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

        $this->info('Import selesai: '.$baris->pluck('unit_kerja')->unique()->count().' unit kerja, '.$baris->count().' pegawai diproses.');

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
        $kolomWajib = ['nama', 'nik', 'jabatan', 'unit_kerja'];
        $error = collect();
        $nikTerlihat = [];

        $baris->each(function (array $row, int $i) use ($kolomWajib, $error, &$nikTerlihat) {
            $baris = $i + 2; // +1 utk 0-index, +1 utk baris header

            foreach ($kolomWajib as $kolom) {
                if (! array_key_exists($kolom, $row) || $row[$kolom] === '') {
                    $error->push("Baris {$baris}: kolom '{$kolom}' kosong atau tidak ada.");
                }
            }

            if (! empty($row['nik'])) {
                if (isset($nikTerlihat[$row['nik']])) {
                    $error->push("Baris {$baris}: NIK '{$row['nik']}' duplikat dgn baris {$nikTerlihat[$row['nik']]} di CSV ini.");
                }
                $nikTerlihat[$row['nik']] = $baris;
            }
        });

        return $error;
    }

    /**
     * @return array{0: int, 1: bool} [urutan, apakah_terdeteksi_dari_keyword]
     */
    private function deteksiUrutan(string $jabatan): array
    {
        $bersih = str_replace(self::PREFIX_DIABAIKAN, '', $jabatan);

        foreach (self::MAPPING_URUTAN as $urutan => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_starts_with($bersih, $keyword) || str_contains($bersih, trim($keyword))) {
                    return [$urutan, true];
                }
            }
        }

        return [self::URUTAN_DEFAULT, false];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $baris
     */
    private function tampilkanRingkasan(\Illuminate\Support\Collection $baris): void
    {
        $unitKerja = $baris->pluck('unit_kerja')->unique();
        $tidakTerdeteksi = $baris->filter(fn (array $r) => ! $r['urutan_terdeteksi']);

        $this->info($baris->count().' pegawai, '.$unitKerja->count().' unit kerja terdeteksi.');

        if ($tidakTerdeteksi->isNotEmpty()) {
            $this->warn($tidakTerdeteksi->count().' jabatan tidak cocok keyword mana pun (urutan default = '.self::URUTAN_DEFAULT.', perlu dicek manual):');
            $this->table(
                ['Nama', 'Jabatan', 'Unit Kerja'],
                $tidakTerdeteksi->map(fn (array $r) => [$r['nama'], $r['jabatan'], $r['unit_kerja']])
            );
        } else {
            $this->info('Semua jabatan berhasil terpetakan ke salah satu jenjang urutan.');
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $baris
     */
    private function simpan(\Illuminate\Support\Collection $baris): void
    {
        $departemenCache = [];
        $jabatanCache = [];

        foreach ($baris as $row) {
            $departemen = $departemenCache[$row['unit_kerja']] ??= Departemen::firstOrCreate(
                ['nama' => $row['unit_kerja']]
            );

            $kodeJabatan = Str::slug($row['jabatan']);
            $kunciJabatan = $departemen->id.'|'.$kodeJabatan;

            $jabatan = $jabatanCache[$kunciJabatan] ??= Jabatan::updateOrCreate(
                ['departemen_id' => $departemen->id, 'kode' => $kodeJabatan],
                ['nama' => $row['jabatan'], 'urutan' => $row['urutan']]
            );

            User::updateOrCreate(
                ['nik' => $row['nik']],
                [
                    'nama' => $row['nama'],
                    'jabatan' => $row['jabatan'],
                    'departemen' => $departemen->nama,
                    'iddep' => $departemen->id,
                    'departemen_id' => $departemen->id,
                    'jabatan_id' => $jabatan->id,
                    'akses' => $row['urutan'] <= 3 ? 'atasan' : 'user',
                    'password' => Hash::make('password'),
                    'password_migrated' => true,
                    'aktif' => true,
                ]
            );
        }
    }
}
