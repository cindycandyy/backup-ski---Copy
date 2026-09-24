<?php

namespace App\Console\Commands;

use App\Models\Departemen;
use App\Models\KenalKaryawan;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Isi data awal kenal_karyawan sekali-jalan: 2 karyawan beda departemen tapi 1 direktorat
 * dianggap otomatis "kenal" kalau level jabatannya sama atau berdekatan (selisih
 * jabatan.urutan <= SELISIH_URUTAN_MAX). Meniru pola pertemuan lintas departemen yang wajar
 * terjadi di level jabatan yang serupa (mis. sesama Staf Muda beda departemen 1 direktorat
 * sering ketemu di rapat/koordinasi, dibanding staf junior dgn direktur).
 *
 * KenalKaryawan::kenal() TIDAK diubah -- command ini murni mengisi tabel kenal_karyawan
 * seperti admin mengisi manual lewat UI, cuma otomatis & sekali jalan. Baris yang dihasilkan
 * tetap terlihat & bisa dihapus manual di halaman Relasi Kenal Karyawan.
 */
class GenerateKenalSelevel extends Command
{
    protected $signature = 'kenal:generate-selevel
        {--selisih=1 : Selisih maksimum jabatan.urutan yang masih dianggap "level dekat"}
        {--dry-run : Tampilkan ringkasan tanpa menyimpan apa pun}';

    protected $description = 'Isi data awal kenal_karyawan: sesama level jabatan (selisih urutan kecil) dalam 1 direktorat dianggap otomatis kenal';

    public function handle(): int
    {
        $selisihMax = (int) $this->option('selisih');

        $semuaKaryawan = User::where('aktif', true)->where('akses', '!=', 'admin')
            ->with('jabatanRef:id,urutan', 'departemenRef:id,nama,direktorat_id')
            ->get(['nik', 'nama', 'departemen_id', 'jabatan_id']);

        $departemenTanpaDirektorat = $semuaKaryawan
            ->filter(fn (User $u) => $u->departemenRef && $u->departemenRef->direktorat_id === null)
            ->pluck('departemenRef.nama')
            ->unique();

        if ($departemenTanpaDirektorat->isNotEmpty()) {
            $this->warn('Departemen tanpa direktorat (dilewati, karyawannya tidak dapat kandidat lintas-direktorat): '.$departemenTanpaDirektorat->implode(', '));
        }

        $karyawan = $semuaKaryawan
            ->filter(fn (User $u) => $u->jabatanRef && $u->departemenRef && $u->departemenRef->direktorat_id !== null)
            ->values();

        if ($karyawan->isEmpty()) {
            $this->error('Tidak ada karyawan dengan data jabatan/departemen/direktorat lengkap.');

            return self::FAILURE;
        }

        $sudahAda = KenalKaryawan::all(['nik_a', 'nik_b'])
            ->map(fn (KenalKaryawan $k) => $k->nik_a.'|'.$k->nik_b)
            ->flip();

        $pasangan = [];

        foreach ($karyawan as $i => $a) {
            for ($j = $i + 1; $j < $karyawan->count(); $j++) {
                $b = $karyawan[$j];

                if ($a->departemen_id === $b->departemen_id) {
                    continue; // sudah otomatis eligible, tidak perlu baris kenal_karyawan
                }

                if ($a->departemenRef->direktorat_id !== $b->departemenRef->direktorat_id) {
                    continue; // beda direktorat, di luar scope aturan ini
                }

                if (abs($a->jabatanRef->urutan - $b->jabatanRef->urutan) > $selisihMax) {
                    continue; // level jabatan terlalu jauh
                }

                [$nikA, $nikB] = KenalKaryawan::urutkan($a->nik, $b->nik);
                $kunci = $nikA.'|'.$nikB;

                if (isset($sudahAda[$kunci])) {
                    continue; // sudah tercatat sebelumnya (manual atau run sebelumnya)
                }

                $pasangan[$kunci] = [$nikA, $nikB];
            }
        }

        $this->info(count($pasangan).' pasangan baru akan ditambahkan ke kenal_karyawan (selisih urutan <= '.$selisihMax.', 1 direktorat, beda departemen).');

        if ($this->option('dry-run')) {
            $this->info('Dry run selesai, tidak ada yang disimpan.');

            return self::SUCCESS;
        }

        if (empty($pasangan)) {
            $this->info('Tidak ada pasangan baru untuk disimpan.');

            return self::SUCCESS;
        }

        if (! $this->confirm('Simpan '.count($pasangan).' pasangan ini ke kenal_karyawan?', true)) {
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        $sekarang = now();
        $baris = array_map(fn ($p) => [
            'nik_a' => $p[0],
            'nik_b' => $p[1],
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ], array_values($pasangan));

        DB::transaction(function () use ($baris) {
            foreach (array_chunk($baris, 500) as $chunk) {
                KenalKaryawan::insert($chunk);
            }
        });

        $this->info('Selesai: '.count($baris).' baris kenal_karyawan tersimpan.');

        return self::SUCCESS;
    }
}
