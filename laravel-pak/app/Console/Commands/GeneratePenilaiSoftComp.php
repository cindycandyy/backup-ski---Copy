<?php

namespace App\Console\Commands;

use App\Models\AtasanKaryawan;
use App\Models\Departemen;
use App\Models\KenalKaryawan;
use App\Models\PenilaiSoftComp;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Usulan awal (draft) assignment penilai Soft Comp per periode. Bukan hasil final -- admin
 * tetap bisa edit manual lewat UI PenilaiSoftComp sesudahnya. Kandidat yang sudah kena cap 8x
 * jadi penilai di periode ini (lihat SimpanPenilaiSoftCompRequest::MAX_JADI_PENILAI) dilewati
 * di semua jalur di bawah, dan akses='admin' selalu dikecualikan total (bukan karyawan).
 *
 * 3 jalur pemilihan penilai, dicek berurutan per karyawan -- yang pertama cocok yang dipakai:
 *
 * 1. Posisi atasan/manajerial (jabatan.urutan <= URUTAN_MAX_ATASAN, yaitu Direktur/SVP/VP-AVP):
 *    8 penilai diambil RANDOM dari seluruh karyawan aktif, tanpa cek eligibility "kenal" sama
 *    sekali -- level ini dianggap cukup luas jaringannya utk dinilai siapa saja.
 * 2. Departemen Komersial (penjualan) yang punya bawahan tercatat di atasan_karyawan: bawahan
 *    langsung (dibalik arah dari atasan_karyawan: siapa yg mencatat org ini sbg atasan_nik
 *    mereka) DIPRIORITASKAN, meniru struktur berjenjang penjualan. Sisa slot sampai 8 diisi
 *    rekan 1 Departemen Komersial secara acak -- seluruh Komersial dianggap saling kenal
 *    walau beda wilayah (mis. Sumatra & Manado), sesuai keputusan atasan.
 * 3. Selain 1 & 2 di atas (aturan umum): kelompok "Atasan+Departemen" digabung jadi 1 (bukan
 *    jatah terpisah kaku) dgn total JATAH_ATASAN_DEPT slot -- ambil semua atasan tercatat
 *    (biasanya cuma 1), sisanya diisi rekan 1 departemen. Ditambah JATAH_LINTAS_DIREKTORAT
 *    slot dari rekan lintas departemen 1 direktorat (wajib ada baris kenal_karyawan eksplisit).
 *    Kalau 1 kelompok kurang kandidat, sisa jatahnya dialihkan ke kelompok lain yg masih ada
 *    kandidat -- pengalihan ini tetap taat KenalKaryawan::kenal() (tidak pernah melompat keluar
 *    1 direktorat kecuali ada relasi kenal manual lintas direktorat).
 */
class GeneratePenilaiSoftComp extends Command
{
    protected $signature = 'softcomp:generate-penilai
        {periode : Tahun periode (mis. 2026)}
        {--dry-run : Tampilkan ringkasan tanpa menyimpan apa pun}';

    protected $description = 'Generate usulan awal assignment penilai Soft Comp (maks 8 slot) per karyawan untuk 1 periode';

    private const MAX_SLOT = 8;

    private const JATAH_ATASAN_DEPT = 5;

    private const JATAH_LINTAS_DIREKTORAT = 3;

    /** Jabatan.urutan 1-3 = Direktur Utama/Direktur, SVP, VP/AVP -- dianggap posisi atasan/manajerial. */
    private const URUTAN_MAX_ATASAN = 3;

    private const MAX_JADI_PENILAI = 8;

    private const NAMA_DEPARTEMEN_KOMERSIAL = 'Departemen Komersial';

    /** @var array<string, int> nik => berapa kali sudah jadi penilai di periode ini (di seluruh assignment, termasuk yg sudah ada sebelumnya) */
    private array $hitungPenilai = [];

    /**
     * @var array<string, true> set pasangan "nikA|nikB" (sudah diurutkan via
     *      KenalKaryawan::urutkan()) yang tercatat kenal -- dimuat sekali di awal supaya
     *      pengecekan lintas-direktorat tidak query DB per pasangan (N x M query kalau
     *      dilakukan per kandidat, terbukti timeout di data 232 karyawan).
     */
    private array $kenalSet = [];

    /**
     * @var array<string, array<int, string>> atasan_nik => daftar karyawan_nik yang mencatat
     *      dia sbg atasan di periode ini -- "bawahan langsung" utk aturan khusus Komersial.
     *      Dimuat sekali (bukan query per karyawan) sama alasannya dgn $kenalSet.
     */
    private array $bawahanDari = [];

    private ?int $departemenKomersialId = null;

    public function handle(): int
    {
        $periode = (int) $this->argument('periode');

        // akses='admin' dikecualikan -- itu akun pengawas sistem, bukan karyawan yang ikut
        // dinilai maupun jadi kandidat penilai. jabatan_id dimuat utk cek urutan (posisi atasan).
        $karyawan = User::where('aktif', true)->where('akses', '!=', 'admin')
            ->with('jabatanRef:id,urutan')
            ->orderBy('nama')
            ->get(['nik', 'nama', 'departemen_id', 'jabatan_id']);

        if ($karyawan->isEmpty()) {
            $this->error('Tidak ada karyawan aktif.');

            return self::FAILURE;
        }

        $sudahAda = PenilaiSoftComp::where('periode', $periode)->pluck('nik')->all();
        $target = $karyawan->reject(fn (User $u) => in_array($u->nik, $sudahAda, true));

        $this->initHitungPenilai($periode);
        $this->initKenalSet();
        $this->initBawahanDari($periode);
        $this->departemenKomersialId = Departemen::where('nama', self::NAMA_DEPARTEMEN_KOMERSIAL)->value('id');

        $usulan = [];
        $ringkasanKurang = [];

        foreach ($target as $u) {
            $slot = $this->pilihPenilaiUntuk($u, $karyawan);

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

    private function initKenalSet(): void
    {
        foreach (KenalKaryawan::all(['nik_a', 'nik_b']) as $row) {
            $this->kenalSet[$row->nik_a.'|'.$row->nik_b] = true;
        }
    }

    private function kenal(string $nikA, string $nikB): bool
    {
        [$a, $b] = KenalKaryawan::urutkan($nikA, $nikB);

        return isset($this->kenalSet[$a.'|'.$b]);
    }

    private function initBawahanDari(int $periode): void
    {
        foreach (AtasanKaryawan::where('periode', $periode)->get(['atasan_nik', 'karyawan_nik']) as $row) {
            $this->bawahanDari[$row->atasan_nik][] = $row->karyawan_nik;
        }
    }

    /**
     * Dispatcher urutan prioritas 3 jalur (lihat docblock class): posisi atasan -> random;
     * Komersial dgn bawahan tercatat -> bawahan dulu, sisanya rekan Komersial; selain itu ->
     * aturan umum 5+3.
     *
     * @param  \Illuminate\Support\Collection<int, User>  $semuaKaryawan
     * @return array<int, string>
     */
    private function pilihPenilaiUntuk(User $target, \Illuminate\Support\Collection $semuaKaryawan): array
    {
        if (($target->jabatanRef?->urutan ?? null) !== null && $target->jabatanRef->urutan <= self::URUTAN_MAX_ATASAN) {
            return $this->pilihPenilaiRandom($target, $semuaKaryawan);
        }

        $bawahan = $this->bawahanDari[$target->nik] ?? [];

        if ($target->departemen_id === $this->departemenKomersialId && ! empty($bawahan)) {
            return $this->pilihPenilaiBawahan($bawahan, $target, $semuaKaryawan);
        }

        return $this->pilihPenilai($target, $semuaKaryawan);
    }

    /**
     * Jalur 1: posisi atasan/manajerial -- 8 penilai diambil acak dari seluruh karyawan aktif,
     * tanpa cek eligibility "kenal" (level ini dianggap cukup luas jaringannya).
     *
     * @param  \Illuminate\Support\Collection<int, User>  $semuaKaryawan
     * @return array<int, string>
     */
    private function pilihPenilaiRandom(User $target, \Illuminate\Support\Collection $semuaKaryawan): array
    {
        $slot = [];

        $kandidat = $semuaKaryawan->where('nik', '!=', $target->nik)->pluck('nik')->shuffle();

        foreach ($kandidat as $nik) {
            if (count($slot) >= self::MAX_SLOT) {
                break;
            }

            if (($this->hitungPenilai[$nik] ?? 0) >= self::MAX_JADI_PENILAI) {
                continue;
            }

            $slot[] = $nik;
        }

        return $slot;
    }

    /**
     * Jalur 2: Departemen Komersial dgn bawahan tercatat -- bawahan langsung diprioritaskan,
     * sisa slot sampai MAX_SLOT diisi rekan 1 Departemen Komersial (acak, supaya beban
     * cap tidak menumpuk di nama-nama awal alfabet).
     *
     * @param  array<int, string>  $bawahan
     * @param  \Illuminate\Support\Collection<int, User>  $semuaKaryawan
     * @return array<int, string>
     */
    private function pilihPenilaiBawahan(array $bawahan, User $target, \Illuminate\Support\Collection $semuaKaryawan): array
    {
        $rekan = $semuaKaryawan
            ->where('departemen_id', $target->departemen_id)
            ->where('nik', '!=', $target->nik)
            ->pluck('nik')
            ->shuffle()
            ->all();

        $slot = [];

        foreach ([...$bawahan, ...$rekan] as $nik) {
            if (count($slot) >= self::MAX_SLOT) {
                break;
            }

            if (in_array($nik, $slot, true) || ($this->hitungPenilai[$nik] ?? 0) >= self::MAX_JADI_PENILAI) {
                continue;
            }

            $slot[] = $nik;
        }

        return $slot;
    }

    /**
     * Jalur 3 (aturan umum): kelompok "Atasan+Departemen" digabung (jatah JATAH_ATASAN_DEPT)
     * + kelompok "Lintas Departemen 1 Direktorat" (jatah JATAH_LINTAS_DIREKTORAT), dgn
     * pengalihan sisa jatah antar 2 kelompok kalau salah satu kekurangan kandidat.
     *
     * @param  \Illuminate\Support\Collection<int, User>  $semuaKaryawan
     * @return array<int, string>
     */
    private function pilihPenilai(User $target, \Illuminate\Support\Collection $semuaKaryawan): array
    {
        $slot = [];

        $kandidatAtasan = AtasanKaryawan::where('karyawan_nik', $target->nik)->pluck('atasan_nik')
            ->reject(fn ($nik) => $nik === $target->nik)
            ->values();

        $kandidatDept = $semuaKaryawan
            ->where('departemen_id', $target->departemen_id)
            ->where('nik', '!=', $target->nik)
            ->pluck('nik')
            ->reject(fn ($nik) => $kandidatAtasan->contains($nik))
            ->values();

        // Atasan+Departemen digabung jadi 1 kelompok (bukan jatah terpisah kaku) -- atasan
        // duluan supaya diprioritaskan mengisi dulu di dalam kelompok gabungan ini.
        $kandidatAtasanDept = $kandidatAtasan->merge($kandidatDept)->values();

        $kandidatLintasDirektorat = $semuaKaryawan
            ->where('nik', '!=', $target->nik)
            ->where('departemen_id', '!=', $target->departemen_id)
            ->pluck('nik')
            ->reject(fn ($nik) => $kandidatAtasan->contains($nik))
            ->filter(fn ($nik) => $this->kenal($target->nik, $nik))
            ->values();

        // Isi jatah per kelompok dulu, supaya bisa dialihkan ke kelompok lain yang masih
        // longgar kalau salah satu kekurangan kandidat (round-robin sederhana: kelompok yang
        // masih ada kandidat & belum penuh kebagian giliran, sampai 8 slot terisi atau semua
        // kandidat di 2 kelompok habis).
        $kumpulan = [
            $kandidatAtasanDept->all(),
            $kandidatLintasDirektorat->all(),
        ];
        $jatah = [self::JATAH_ATASAN_DEPT, self::JATAH_LINTAS_DIREKTORAT];
        $terisi = [0, 0];
        $indeks = [0, 0];

        // Tahap 1: isi sesuai jatah masing-masing kelompok.
        for ($k = 0; $k < 2; $k++) {
            while ($terisi[$k] < $jatah[$k] && $indeks[$k] < count($kumpulan[$k]) && count($slot) < self::MAX_SLOT) {
                $nik = $kumpulan[$k][$indeks[$k]];
                $indeks[$k]++;

                if (($this->hitungPenilai[$nik] ?? 0) >= self::MAX_JADI_PENILAI) {
                    continue;
                }

                $slot[] = $nik;
                $terisi[$k]++;
            }
        }

        // Tahap 2: sisa slot yang belum terisi (krn 1+ kelompok kekurangan kandidat) dialihkan
        // bergiliran ke kelompok lain yang masih punya kandidat tersisa.
        while (count($slot) < self::MAX_SLOT) {
            $adaYangDiisi = false;

            for ($k = 0; $k < 2 && count($slot) < self::MAX_SLOT; $k++) {
                while ($indeks[$k] < count($kumpulan[$k])) {
                    $nik = $kumpulan[$k][$indeks[$k]];
                    $indeks[$k]++;

                    if (($this->hitungPenilai[$nik] ?? 0) >= self::MAX_JADI_PENILAI) {
                        continue;
                    }

                    $slot[] = $nik;
                    $adaYangDiisi = true;
                    break;
                }
            }

            if (! $adaYangDiisi) {
                break; // semua kandidat di 2 kelompok sudah habis dicoba
            }
        }

        return array_slice($slot, 0, self::MAX_SLOT);
    }
}
