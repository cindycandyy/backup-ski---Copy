<?php

namespace App\Console\Commands;

use App\Models\AtasanKaryawan;
use App\Models\PenilaianSoftComp;
use App\Models\PenilaiSoftComp;
use App\Models\User;
use App\Services\PilihanPenilaiSoftComp;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rapikan penugasan penilai Soft Comp yang sudah ada pada suatu periode supaya setiap
 * penilai aktif non-admin memiliki komposisi: 5 WAJIB (1 departemen / bawahan langsung)
 * + maksimal 3 PILIHAN (lintas departemen dalam 1 direktorat), dengan batas total 8 tugas.
 *
 * Pasangan yang sudah memiliki sesi penilaian (PenilaianSoftComp) dilindungi dan tidak
 * pernah dihapus, tetap dihitung pada kategorinya masing-masing.
 */
class RapikanPenilaiSoftComp extends Command
{
    protected $signature = 'softcomp:rapikan-penilai
        {periode : Tahun periode (mis. 2026)}
        {--dry-run : Hitung dan laporkan perubahan tanpa menyimpan apa pun}
        {--detail= : Cetak detail perubahan untuk satu NIK penilai}';

    protected $description = 'Rapikan penugasan penilai Soft Comp (5 wajib + maks 3 pilihan se-direktorat, lindungi yang sudah ada sesi penilaian)';

    private const JATAH_WAJIB = 5;

    private const JATAH_PILIHAN = PilihanPenilaiSoftComp::JATAH;

    private const MAKS_DIPILIH = PilihanPenilaiSoftComp::MAKS_DIPILIH;

    private const MAKS_TUGAS = PilihanPenilaiSoftComp::MAKS_TUGAS;

    private const MAKS_ITERASI_TUKAR = 1000;

    public function handle(): int
    {
        $periode = (int) $this->argument('periode');
        $dryRun = (bool) $this->option('dry-run');
        $rawDetail = $this->option('detail');
        $detailNik = is_string($rawDetail) && trim($rawDetail) !== '' ? trim($rawDetail) : null;

        /** @var Collection<string, User> $semuaUser */
        $semuaUser = User::with('departemenRef:id,nama,direktorat_id')
            ->get(['id', 'nik', 'nama', 'departemen_id', 'departemen', 'akses', 'aktif', 'jabatan'])
            ->keyBy('nik');

        /** @var Collection<string, User> $penilaiValid */
        $penilaiValid = $semuaUser->filter(fn (User $u) => $u->aktif && $u->akses !== 'admin');

        /** @var array<string, array<string, true>> $bawahanSet */
        $bawahanSet = [];
        /** @var array<string, list<string>> $bawahanList */
        $bawahanList = [];

        $atasanRows = AtasanKaryawan::where('periode', $periode)->get(['atasan_nik', 'karyawan_nik']);
        foreach ($atasanRows as $ak) {
            $atasanNik = (string) $ak->atasan_nik;
            $karyawanNik = (string) $ak->karyawan_nik;
            if (! isset($bawahanSet[$atasanNik][$karyawanNik])) {
                $bawahanSet[$atasanNik][$karyawanNik] = true;
                $bawahanList[$atasanNik][] = $karyawanNik;
            }
        }

        /** @var array<string, true> $protectedSet */
        $protectedSet = [];
        $sesiRows = PenilaianSoftComp::where('periode', $periode)->get(['nikpenilai', 'nik']);
        foreach ($sesiRows as $sesi) {
            $protectedSet[$sesi->nikpenilai.'|'.$sesi->nik] = true;
        }

        /** @var Collection<string, PenilaiSoftComp> $existingRows */
        $existingRows = PenilaiSoftComp::where('periode', $periode)->get()->keyBy('nik');

        /** @var array<string, array<string, ?string>> $slotsByTarget */
        $slotsByTarget = [];
        foreach ($existingRows as $targetNik => $row) {
            $slots = [];
            foreach (PenilaiSoftComp::SLOT_KEYS as $slot) {
                $val = $row->{$slot};
                $slots[$slot] = ($val !== null && $val !== '') ? (string) $val : null;
            }
            $slotsByTarget[(string) $targetNik] = $slots;
        }

        $isWajib = function (string $rNik, string $tNik) use ($semuaUser, $bawahanSet): bool {
            if (isset($bawahanSet[$rNik][$tNik])) {
                return true;
            }

            $deptR = $semuaUser->get($rNik)?->departemen_id;
            $deptT = $semuaUser->get($tNik)?->departemen_id;

            return $deptR !== null && $deptR === $deptT;
        };

        $isProtected = static fn (string $rNik, string $tNik): bool => isset($protectedSet[$rNik.'|'.$tNik]);

        $direktoratOf = static fn (?User $u): ?int => $u?->departemenRef?->direktorat_id;

        $isSameDirektorat = function (string $rNik, string $tNik) use ($semuaUser, $direktoratOf): bool {
            $dirR = $direktoratOf($semuaUser->get($rNik));
            $dirT = $direktoratOf($semuaUser->get($tNik));

            return $dirR !== null && $dirT !== null && $dirR === $dirT;
        };

        // Pilihan lintas direktorat sah kalau keduanya satu level jabatan (SVP = SPM = Staf Utama; VP = Staf Madya; AVP).
        $pilihan = app(PilihanPenilaiSoftComp::class);
        $isSesamaLevel = function (string $rNik, string $tNik) use ($semuaUser, $pilihan): bool {
            $r = $semuaUser->get($rNik);
            $t = $semuaUser->get($tNik);
            $level = $r ? $pilihan->levelPimpinan($r) : null;

            return $level !== null && $t !== null && $pilihan->levelPimpinan($t) === $level;
        };

        // Indeks tugas saat ini per penilai valid: $tugasPenilai[rNik][tNik] = 'wajib'|'pilihan'
        /** @var array<string, array<string, string>> $tugasPenilai */
        $tugasPenilai = [];
        foreach ($penilaiValid as $u) {
            $tugasPenilai[$u->nik] = [];
        }

        foreach ($slotsByTarget as $targetNik => $slots) {
            $unikPenilai = array_unique(array_filter($slots, static fn ($v) => $v !== null));
            foreach ($unikPenilai as $pNik) {
                if (! $penilaiValid->has($pNik) || $pNik === $targetNik) {
                    continue;
                }
                $tugasPenilai[$pNik][$targetNik] = $isWajib($pNik, $targetNik) ? 'wajib' : 'pilihan';
            }
        }

        $hitungPola = function () use ($penilaiValid, &$tugasPenilai): array {
            $pola = [];
            foreach ($penilaiValid as $u) {
                $w = 0;
                $p = 0;
                foreach ($tugasPenilai[$u->nik] as $tipe) {
                    if ($tipe === 'wajib') {
                        $w++;
                    } else {
                        $p++;
                    }
                }
                $key = "w{$w}/p{$p}";
                if (! isset($pola[$key])) {
                    $pola[$key] = ['w' => $w, 'p' => $p, 'count' => 0];
                }
                $pola[$key]['count']++;
            }

            return $pola;
        };

        $polaSebelum = $hitungPola();

        $detailSebelum = null;
        if ($detailNik !== null && $penilaiValid->has($detailNik)) {
            $wAwal = 0;
            $pAwal = 0;
            foreach ($tugasPenilai[$detailNik] as $tipe) {
                if ($tipe === 'wajib') {
                    $wAwal++;
                } else {
                    $pAwal++;
                }
            }
            $detailSebelum = ['w' => $wAwal, 'p' => $pAwal];
        }

        /** @var array<string, true> $dirtyTargets */
        $dirtyTargets = [];
        $hapusLintasDir = 0;
        $hapusKelebihan = 0;
        $hapusKelebihanMasuk = 0;
        $dilindungiLintasDir = 0;
        $dilindungiKelebihan = 0;
        $dilindungiKelebihanMasuk = 0;
        $totalDilindungi = 0;
        $jumlahDitambah = 0;
        $jumlahTukar = 0;

        /** @var list<array{nik: string, alasan: string}> $detailDihapus */
        $detailDihapus = [];
        /** @var list<array{nik: string, slot: string, sumber: string}> $detailDitambah */
        $detailDitambah = [];
        /** @var list<array{nik: string, alasan: string}> $detailDilindungi */
        $detailDilindungi = [];

        $hapusPasangan = function (string $rNik, string $tNik) use (&$slotsByTarget, &$dirtyTargets, &$tugasPenilai): void {
            if (isset($slotsByTarget[$tNik])) {
                foreach (PenilaiSoftComp::SLOT_KEYS as $slot) {
                    if ($slotsByTarget[$tNik][$slot] === $rNik) {
                        $slotsByTarget[$tNik][$slot] = null;
                        $dirtyTargets[$tNik] = true;
                    }
                }
            }
            unset($tugasPenilai[$rNik][$tNik]);
        };

        // Langkah 1: Hapus pasangan PILIHAN yang basi (hanya yang TIDAK dilindungi).
        foreach ($penilaiValid as $penilai) {
            $rNik = $penilai->nik;
            $sisaPilihanProtected = [];
            $sisaPilihanUnprotected = [];

            foreach ($tugasPenilai[$rNik] as $tNik => $tipe) {
                $protected = $isProtected($rNik, $tNik);
                if ($protected) {
                    $totalDilindungi++;
                }

                if ($tipe !== 'pilihan') {
                    continue;
                }

                // 1a. Pilihan lintas direktorat (atau salah satu tanpa direktorat) tidak sah.
                if (! $isSameDirektorat($rNik, $tNik) && ! $isSesamaLevel($rNik, $tNik)) {
                    if ($protected) {
                        $dilindungiLintasDir++;
                        $sisaPilihanProtected[] = $tNik;
                        if ($rNik === $detailNik) {
                            $detailDilindungi[] = ['nik' => $tNik, 'alasan' => 'lintas direktorat'];
                        }
                    } else {
                        $hapusPasangan($rNik, $tNik);
                        $hapusLintasDir++;
                        if ($rNik === $detailNik) {
                            $detailDihapus[] = ['nik' => $tNik, 'alasan' => 'lintas direktorat'];
                        }
                    }

                    continue;
                }

                if ($protected) {
                    $sisaPilihanProtected[] = $tNik;
                } else {
                    $sisaPilihanUnprotected[] = $tNik;
                }
            }

            // 1b. Jika sisa PILIHAN (dilindungi + tidak) > 3, hapus kelebihan tidak dilindungi secara acak.
            $sisaTotal = count($sisaPilihanProtected) + count($sisaPilihanUnprotected);
            if ($sisaTotal > self::JATAH_PILIHAN) {
                $kelebihan = $sisaTotal - self::JATAH_PILIHAN;
                $acak = collect($sisaPilihanUnprotected)->shuffle()->values()->all();
                $untukDihapus = array_slice($acak, 0, $kelebihan);

                foreach ($untukDihapus as $tNik) {
                    $hapusPasangan($rNik, $tNik);
                    $hapusKelebihan++;
                    if ($rNik === $detailNik) {
                        $detailDihapus[] = ['nik' => $tNik, 'alasan' => 'kelebihan pilihan (>3)'];
                    }
                }

                $sisaKelebihanTerlindungi = $kelebihan - count($untukDihapus);
                if ($sisaKelebihanTerlindungi > 0) {
                    $dilindungiKelebihan += $sisaKelebihanTerlindungi;
                    if ($rNik === $detailNik) {
                        foreach ($sisaPilihanProtected as $tNik) {
                            $sudahTercatat = collect($detailDilindungi)->contains('nik', $tNik);
                            if (! $sudahTercatat) {
                                $detailDilindungi[] = ['nik' => $tNik, 'alasan' => 'kelebihan pilihan (>3)'];
                            }
                        }
                    }
                }
            }
        }

        // Langkah 1c: Pangkas kelebihan PILIHAN MASUK (> MAKS_DIPILIH) per target sebelum menambah wajib.
        // Pertahankan pasangan dilindungi dan penilai dengan urutan slot paling awal (siapa cepat dia dapat).
        foreach (array_keys($slotsByTarget) as $rawTargetNik) {
            $targetNik = (string) $rawTargetNik;
            $seen = [];
            $pilihanMasukProtected = [];
            $pilihanMasukUnprotected = [];

            foreach (PenilaiSoftComp::SLOT_KEYS as $slot) {
                $pNik = $slotsByTarget[$targetNik][$slot];
                if ($pNik === null || $pNik === $targetNik || isset($seen[$pNik])) {
                    continue;
                }
                $seen[$pNik] = true;

                if ($isWajib($pNik, $targetNik)) {
                    continue;
                }

                if ($isProtected($pNik, $targetNik)) {
                    $pilihanMasukProtected[] = $pNik;
                } else {
                    $pilihanMasukUnprotected[] = $pNik;
                }
            }

            $totalMasuk = count($pilihanMasukProtected) + count($pilihanMasukUnprotected);
            if ($totalMasuk <= self::MAKS_DIPILIH) {
                continue;
            }

            $kelebihan = $totalMasuk - self::MAKS_DIPILIH;
            $jatahUnprotected = max(0, self::MAKS_DIPILIH - count($pilihanMasukProtected));
            $untukDihapus = array_slice($pilihanMasukUnprotected, $jatahUnprotected);

            foreach ($untukDihapus as $pNik) {
                $hapusPasangan($pNik, $targetNik);
                $hapusKelebihanMasuk++;
                if ($pNik === $detailNik) {
                    $detailDihapus[] = ['nik' => $targetNik, 'alasan' => 'kelebihan pilihan masuk (>3)'];
                }
            }

            $sisaKelebihanMasukTerlindungi = $kelebihan - count($untukDihapus);
            if ($sisaKelebihanMasukTerlindungi > 0) {
                $dilindungiKelebihanMasuk += $sisaKelebihanMasukTerlindungi;
                if ($detailNik !== null && in_array($detailNik, $pilihanMasukProtected, true)) {
                    $sudahTercatat = collect($detailDilindungi)->contains('nik', $targetNik);
                    if (! $sudahTercatat) {
                        $detailDilindungi[] = ['nik' => $targetNik, 'alasan' => 'kelebihan pilihan masuk (>3)'];
                    }
                }
            }
        }

        // Helper status saat ini untuk Langkah 2.
        $countWajibPenilai = static function (string $rNik) use (&$tugasPenilai): int {
            $n = 0;
            foreach ($tugasPenilai[$rNik] as $tipe) {
                if ($tipe === 'wajib') {
                    $n++;
                }
            }

            return $n;
        };

        $countTotalPenilai = static function (string $rNik) use (&$tugasPenilai): int {
            return count($tugasPenilai[$rNik]);
        };

        $countTotalSlots = static function (string $tNik) use (&$slotsByTarget): int {
            if (! isset($slotsByTarget[$tNik])) {
                return 0;
            }
            $n = 0;
            foreach (PenilaiSoftComp::SLOT_KEYS as $slot) {
                if ($slotsByTarget[$tNik][$slot] !== null) {
                    $n++;
                }
            }

            return $n;
        };

        $countWajibTarget = static function (string $tNik) use (&$slotsByTarget, $isWajib): int {
            if (! isset($slotsByTarget[$tNik])) {
                return 0;
            }
            $unik = array_unique(array_filter($slotsByTarget[$tNik], static fn ($v) => $v !== null));
            $n = 0;
            foreach ($unik as $pNik) {
                if ($pNik !== $tNik && $isWajib($pNik, $tNik)) {
                    $n++;
                }
            }

            return $n;
        };

        $bisaDitambahWajib = static function (string $rNik, string $tNik) use (
            $penilaiValid,
            &$tugasPenilai,
            $countTotalSlots,
            $countWajibTarget
        ): bool {
            return $tNik !== $rNik
                && $penilaiValid->has($tNik)
                && ! isset($tugasPenilai[$rNik][$tNik])
                && $countTotalSlots($tNik) < count(PenilaiSoftComp::SLOT_KEYS)
                && $countWajibTarget($tNik) < self::JATAH_WAJIB;
        };

        $tambahWajib = function (string $rNik, string $tNik, string $sumber) use (
            &$slotsByTarget,
            &$dirtyTargets,
            &$tugasPenilai,
            &$jumlahDitambah,
            $detailNik,
            &$detailDitambah
        ): void {
            if (! isset($slotsByTarget[$tNik])) {
                $slotsByTarget[$tNik] = array_fill_keys(PenilaiSoftComp::SLOT_KEYS, null);
            }

            $slotKosong = null;
            foreach (PenilaiSoftComp::SLOT_KEYS as $slot) {
                if ($slotsByTarget[$tNik][$slot] === null) {
                    $slotKosong = $slot;
                    break;
                }
            }

            if ($slotKosong === null) {
                return;
            }

            $slotsByTarget[$tNik][$slotKosong] = $rNik;
            $dirtyTargets[$tNik] = true;
            $tugasPenilai[$rNik][$tNik] = 'wajib';
            $jumlahDitambah++;

            if ($rNik === $detailNik) {
                $detailDitambah[] = ['nik' => $tNik, 'slot' => $slotKosong, 'sumber' => $sumber];
            }
        };

        // Langkah 2a: Prioritas bawahan langsung terlebih dahulu (seperti generator), hanya jika wajib < 5.
        foreach (collect(array_keys($bawahanList))->shuffle() as $rawAtasanNik) {
            $atasanNik = (string) $rawAtasanNik;
            if (! $penilaiValid->has($atasanNik)) {
                continue;
            }

            while ($countWajibPenilai($atasanNik) < self::JATAH_WAJIB && $countTotalPenilai($atasanNik) < self::MAKS_TUGAS) {
                $kandidat = collect($bawahanList[$atasanNik])
                    ->filter(fn (string $subNik) => $bisaDitambahWajib($atasanNik, $subNik))
                    ->values();

                if ($kandidat->isEmpty()) {
                    break;
                }

                $minLoad = $kandidat->min(fn (string $subNik) => $countTotalSlots($subNik));
                $terpilihNik = $kandidat->filter(fn (string $subNik) => $countTotalSlots($subNik) === $minLoad)->random();

                $tambahWajib($atasanNik, $terpilihNik, 'bawahan langsung');
            }
        }

        // Langkah 2b: Lengkapi sisa WAJIB sampai 5 dengan rekan satu departemen (beban total terendah, seri diacak).
        $rekanPerDept = $penilaiValid->whereNotNull('departemen_id')->groupBy('departemen_id');

        foreach ($penilaiValid->values()->shuffle() as $penilai) {
            $rNik = $penilai->nik;
            if ($penilai->departemen_id === null) {
                continue;
            }

            $rekanDept = $rekanPerDept->get($penilai->departemen_id, collect());

            while ($countWajibPenilai($rNik) < self::JATAH_WAJIB && $countTotalPenilai($rNik) < self::MAKS_TUGAS) {
                $kandidat = $rekanDept
                    ->filter(fn (User $u) => $bisaDitambahWajib($rNik, $u->nik))
                    ->values();

                if ($kandidat->isEmpty()) {
                    break;
                }

                $minLoad = $kandidat->min(fn (User $u) => $countTotalSlots($u->nik));
                $terpilih = $kandidat->filter(fn (User $u) => $countTotalSlots($u->nik) === $minLoad)->random();

                $tambahWajib($rNik, $terpilih->nik, 'rekan departemen');
            }
        }

        // Langkah 2c: Tukar pasangan (augmenting path 1 langkah, fallback 2 langkah) untuk penilai yang wajib < 5.
        $kandidatWajibUntuk = static function (string $rNik) use ($penilaiValid, $bawahanList, $rekanPerDept): array {
            $seen = [$rNik => true];
            $hasil = [];

            foreach ($bawahanList[$rNik] ?? [] as $subNik) {
                if (! isset($seen[$subNik]) && $penilaiValid->has($subNik)) {
                    $seen[$subNik] = true;
                    $hasil[] = $subNik;
                }
            }

            $deptId = $penilaiValid->get($rNik)?->departemen_id;
            if ($deptId !== null) {
                foreach ($rekanPerDept->get($deptId, collect()) as $rekan) {
                    if (! isset($seen[$rekan->nik])) {
                        $seen[$rekan->nik] = true;
                        $hasil[] = $rekan->nik;
                    }
                }
            }

            return $hasil;
        };

        $cariTargetPengganti = static function (string $zNik, string $tNik) use (
            $kandidatWajibUntuk,
            $bawahanSet,
            $isWajib,
            $bisaDitambahWajib,
            $countTotalSlots
        ): ?string {
            $terbaikNik = null;
            $minLoad = PHP_INT_MAX;

            foreach ($kandidatWajibUntuk($zNik) as $yNik) {
                if ($yNik === $tNik) {
                    continue;
                }
                if (isset($bawahanSet[$zNik][$tNik]) && ! isset($bawahanSet[$zNik][$yNik])) {
                    continue;
                }
                if (! $isWajib($zNik, $yNik) || ! $bisaDitambahWajib($zNik, $yNik)) {
                    continue;
                }

                $load = $countTotalSlots($yNik);
                if ($load < $minLoad) {
                    $minLoad = $load;
                    $terbaikNik = $yNik;
                }
            }

            return $terbaikNik;
        };

        $penilaiWajibBisaDipindah = static function (string $tNik, array $kecuali) use (
            &$slotsByTarget,
            $penilaiValid,
            &$tugasPenilai,
            $isProtected
        ): array {
            if (! isset($slotsByTarget[$tNik])) {
                return [];
            }

            $hasil = [];
            $unik = array_unique(array_filter($slotsByTarget[$tNik], static fn ($v) => $v !== null));
            foreach ($unik as $zNik) {
                if ($zNik === $tNik || isset($kecuali[$zNik]) || ! $penilaiValid->has($zNik)) {
                    continue;
                }
                if (($tugasPenilai[$zNik][$tNik] ?? null) !== 'wajib') {
                    continue;
                }
                if ($isProtected($zNik, $tNik)) {
                    continue;
                }
                $hasil[] = $zNik;
            }

            return $hasil;
        };

        $targetPenuhBisaDitukar = static function (string $rNik, string $tNik) use (
            $penilaiValid,
            &$tugasPenilai,
            $isWajib,
            $countWajibTarget,
            $countTotalSlots
        ): bool {
            if ($tNik === $rNik || ! $penilaiValid->has($tNik) || isset($tugasPenilai[$rNik][$tNik]) || ! $isWajib($rNik, $tNik)) {
                return false;
            }

            $wajibMasuk = $countWajibTarget($tNik);
            $slotMasuk = $countTotalSlots($tNik);

            if ($wajibMasuk > self::JATAH_WAJIB) {
                return false;
            }

            return $wajibMasuk === self::JATAH_WAJIB || $slotMasuk >= count(PenilaiSoftComp::SLOT_KEYS);
        };

        $cobaTukarPasangan = function (string $xNik) use (
            $kandidatWajibUntuk,
            $targetPenuhBisaDitukar,
            $penilaiWajibBisaDipindah,
            $cariTargetPengganti,
            $bawahanSet,
            $hapusPasangan,
            $tambahWajib,
            $detailNik,
            &$detailDihapus
        ): bool {
            $kandidatT1 = [];
            foreach ($kandidatWajibUntuk($xNik) as $t1Nik) {
                if ($targetPenuhBisaDitukar($xNik, $t1Nik)) {
                    $kandidatT1[] = $t1Nik;
                }
            }

            // 1. Coba swap tunggal: hapus Z1->T1, tambah Z1->Y, tambah X->T1.
            foreach ($kandidatT1 as $t1Nik) {
                foreach ($penilaiWajibBisaDipindah($t1Nik, [$xNik => true]) as $z1Nik) {
                    $yNik = $cariTargetPengganti($z1Nik, $t1Nik);
                    if ($yNik === null) {
                        continue;
                    }

                    $hapusPasangan($z1Nik, $t1Nik);
                    if ($z1Nik === $detailNik) {
                        $detailDihapus[] = ['nik' => $t1Nik, 'alasan' => 'tukar pasangan'];
                    }
                    $tambahWajib($z1Nik, $yNik, 'tukar pasangan');
                    $tambahWajib($xNik, $t1Nik, 'tukar pasangan');

                    return true;
                }
            }

            // 2. Fallback swap 2 langkah: hapus Z2->T2, tambah Z2->Y, hapus Z1->T1, tambah Z1->T2, tambah X->T1.
            foreach ($kandidatT1 as $t1Nik) {
                foreach ($penilaiWajibBisaDipindah($t1Nik, [$xNik => true]) as $z1Nik) {
                    foreach ($kandidatWajibUntuk($z1Nik) as $t2Nik) {
                        if ($t2Nik === $t1Nik || ! $targetPenuhBisaDitukar($z1Nik, $t2Nik)) {
                            continue;
                        }
                        if (isset($bawahanSet[$z1Nik][$t1Nik]) && ! isset($bawahanSet[$z1Nik][$t2Nik])) {
                            continue;
                        }

                        foreach ($penilaiWajibBisaDipindah($t2Nik, [$xNik => true, $z1Nik => true]) as $z2Nik) {
                            $yNik = $cariTargetPengganti($z2Nik, $t2Nik);
                            if ($yNik === null || $yNik === $t1Nik) {
                                continue;
                            }

                            $hapusPasangan($z2Nik, $t2Nik);
                            if ($z2Nik === $detailNik) {
                                $detailDihapus[] = ['nik' => $t2Nik, 'alasan' => 'tukar pasangan'];
                            }
                            $tambahWajib($z2Nik, $yNik, 'tukar pasangan');

                            $hapusPasangan($z1Nik, $t1Nik);
                            if ($z1Nik === $detailNik) {
                                $detailDihapus[] = ['nik' => $t1Nik, 'alasan' => 'tukar pasangan'];
                            }
                            $tambahWajib($z1Nik, $t2Nik, 'tukar pasangan');

                            $tambahWajib($xNik, $t1Nik, 'tukar pasangan');

                            return true;
                        }
                    }
                }
            }

            return false;
        };

        for ($iterasi = 0; $iterasi < self::MAKS_ITERASI_TUKAR; $iterasi++) {
            $adaPerbaikan = false;

            foreach ($penilaiValid as $penilai) {
                $xNik = $penilai->nik;
                while ($countWajibPenilai($xNik) < self::JATAH_WAJIB && $countTotalPenilai($xNik) < self::MAKS_TUGAS) {
                    if (! $cobaTukarPasangan($xNik)) {
                        break;
                    }
                    $jumlahTukar++;
                    $adaPerbaikan = true;
                }
            }

            if (! $adaPerbaikan) {
                break;
            }
        }

        // Simpan dalam satu transaksi jika bukan dry-run.
        if (! $dryRun && $dirtyTargets !== []) {
            DB::transaction(function () use ($dirtyTargets, $slotsByTarget, $existingRows, $periode): void {
                foreach (array_keys($dirtyTargets) as $targetNik) {
                    $slotData = $slotsByTarget[$targetNik];

                    if ($existingRows->has($targetNik)) {
                        PenilaiSoftComp::whereKey($existingRows->get($targetNik)->id)
                            ->update($slotData);
                    } else {
                        PenilaiSoftComp::create(array_merge([
                            'nik' => $targetNik,
                            'periode' => $periode,
                        ], $slotData));
                    }
                }
            });
        }

        $polaSesudah = $hitungPola();

        // Kumpulkan penilai yang tetap < 5 wajib beserta alasannya.
        $kurangWajib = [];
        foreach ($penilaiValid as $penilai) {
            $rNik = $penilai->nik;
            $w = $countWajibPenilai($rNik);
            if ($w >= self::JATAH_WAJIB) {
                continue;
            }

            $total = $countTotalPenilai($rNik);
            $p = $total - $w;
            $deptNama = $penilai->departemenRef?->nama ?? ($penilai->departemen ?: '-');
            $jumlahRekan = $penilai->departemen_id !== null
                ? max(0, $rekanPerDept->get($penilai->departemen_id, collect())->count() - 1)
                : 0;

            if ($total >= self::MAKS_TUGAS) {
                $alasan = "batas MAKS_TUGAS 8 tercapai (pilihan dilindungi={$p})";
            } elseif ($penilai->departemen_id === null) {
                $alasan = 'tidak memiliki departemen';
            } elseif ($jumlahRekan < self::JATAH_WAJIB) {
                $alasan = "departemen kecil ({$jumlahRekan} rekan aktif)";
            } else {
                $alasan = 'rekan/bawahan tersisa sudah penuh kuota wajib (5) atau slot penuh (8)';
            }

            $kurangWajib[] = [
                'nik' => $rNik,
                'nama' => $penilai->nama,
                'departemen' => $deptNama,
                'rekan' => $jumlahRekan,
                'pola' => "w{$w}/p{$p}",
                'alasan' => $alasan,
            ];
        }

        usort($kurangWajib, static fn (array $a, array $b) => [$a['departemen'], $a['nik']] <=> [$b['departemen'], $b['nik']]);

        // === Cetak keluaran konsol ===
        $modeLabel = $dryRun ? '[DRY-RUN]' : '[SIMPAN]';
        $this->info("{$modeLabel} Perapian Penilai Soft Comp Periode {$periode} (penilai valid: {$penilaiValid->count()})");
        $this->newLine();

        // 1. Ringkasan pola sebelum -> sesudah
        $this->line('Ringkasan pola penilai (wajib/pilihan) sebelum -> sesudah:');
        $semuaKunciPola = [];
        foreach ($polaSebelum as $k => $v) {
            $semuaKunciPola[$k] = [$v['w'], $v['p']];
        }
        foreach ($polaSesudah as $k => $v) {
            $semuaKunciPola[$k] = [$v['w'], $v['p']];
        }
        uasort($semuaKunciPola, static fn (array $a, array $b) => $a <=> $b);

        foreach (array_keys($semuaKunciPola) as $k) {
            $before = $polaSebelum[$k]['count'] ?? 0;
            $after = $polaSesudah[$k]['count'] ?? 0;
            $this->line("  {$k}: {$before} -> {$after}");
        }

        // 2. Ringkasan perubahan pasangan
        $this->newLine();
        $totalDihapus = $hapusLintasDir + $hapusKelebihan + $hapusKelebihanMasuk;
        $dilindungiDipertahankan = $dilindungiLintasDir + $dilindungiKelebihan + $dilindungiKelebihanMasuk;
        $this->line("Pasangan dihapus: {$totalDihapus} (lintas direktorat: {$hapusLintasDir}, kelebihan >3: {$hapusKelebihan}, kelebihan pilihan masuk >3: {$hapusKelebihanMasuk})");
        $this->line("Pasangan ditambah (wajib): {$jumlahDitambah} (tukar pasangan: {$jumlahTukar})");
        $this->line("Pasangan dilindungi dipertahankan: {$dilindungiDipertahankan} (lintas direktorat: {$dilindungiLintasDir}, kelebihan >3: {$dilindungiKelebihan}, kelebihan pilihan masuk >3: {$dilindungiKelebihanMasuk}; total sesi penilaian: {$totalDilindungi})");
        $this->line('Baris penilai_soft_comp berubah/baru: '.count($dirtyTargets));

        // 3. Daftar penilai yang tetap < 5 wajib
        $this->newLine();
        $this->line('Penilai tetap < '.self::JATAH_WAJIB.' wajib: '.count($kurangWajib).' orang');
        if ($kurangWajib !== []) {
            $this->table(
                ['NIK', 'Nama', 'Departemen', 'Rekan', 'Pola', 'Alasan'],
                array_map(static fn (array $r) => [
                    $r['nik'],
                    $r['nama'],
                    $r['departemen'],
                    (string) $r['rekan'],
                    $r['pola'],
                    $r['alasan'],
                ], $kurangWajib)
            );
        }

        // 4. Detail satu NIK (opsional)
        if ($detailNik !== null) {
            $this->newLine();
            $this->cetakDetailNik(
                $detailNik,
                $semuaUser,
                $penilaiValid,
                $detailSebelum,
                $countWajibPenilai,
                $countTotalPenilai,
                $detailDihapus,
                $detailDitambah,
                $detailDilindungi
            );
        }

        $this->newLine();
        if ($dryRun) {
            $this->info('Dry run selesai, tidak ada perubahan yang disimpan.');
        } elseif ($dirtyTargets === []) {
            $this->info('Tidak ada perubahan yang perlu disimpan.');
        } else {
            $this->info('Selesai: perubahan tersimpan dalam satu transaksi.');
        }

        return self::SUCCESS;
    }

    /**
     * @param  Collection<string, User>  $semuaUser
     * @param  Collection<string, User>  $penilaiValid
     * @param  array{w: int, p: int}|null  $detailSebelum
     * @param  list<array{nik: string, alasan: string}>  $detailDihapus
     * @param  list<array{nik: string, slot: string, sumber: string}>  $detailDitambah
     * @param  list<array{nik: string, alasan: string}>  $detailDilindungi
     */
    private function cetakDetailNik(
        string $detailNik,
        Collection $semuaUser,
        Collection $penilaiValid,
        ?array $detailSebelum,
        callable $countWajibPenilai,
        callable $countTotalPenilai,
        array $detailDihapus,
        array $detailDitambah,
        array $detailDilindungi
    ): void {
        if (! $penilaiValid->has($detailNik)) {
            $this->warn("Detail NIK {$detailNik}: tidak ditemukan sebagai penilai valid (aktif & bukan admin).");

            return;
        }

        $u = $penilaiValid->get($detailNik);
        $deptNama = $u->departemenRef?->nama ?? ($u->departemen ?: '-');
        $dirId = $u->departemenRef?->direktorat_id;
        $wAfter = $countWajibPenilai($detailNik);
        $pAfter = $countTotalPenilai($detailNik) - $wAfter;
        $polaBeforeStr = $detailSebelum ? "w{$detailSebelum['w']}/p{$detailSebelum['p']}" : '-';
        $polaAfterStr = "w{$wAfter}/p{$pAfter}";

        $this->info("=== Detail NIK {$detailNik} ===");
        $this->line("Nama: {$u->nama} | Departemen: {$deptNama} | Direktorat ID: ".($dirId ?? '-'));
        $this->line("Pola: {$polaBeforeStr} -> {$polaAfterStr}");

        $formatTarget = function (string $tNik) use ($semuaUser): string {
            $t = $semuaUser->get($tNik);
            if (! $t) {
                return "{$tNik} (tidak ditemukan di users)";
            }
            $tDept = $t->departemenRef?->nama ?? ($t->departemen ?: '-');
            $tDir = $t->departemenRef?->direktorat_id ?? '-';

            return "{$tNik} - {$t->nama} [dept: {$tDept}, dir: {$tDir}]";
        };

        $this->line('Dihapus ('.count($detailDihapus).'):');
        if ($detailDihapus === []) {
            $this->line('  (tidak ada)');
        } else {
            foreach ($detailDihapus as $item) {
                $this->line('  - '.$formatTarget($item['nik'])." ({$item['alasan']})");
            }
        }

        $this->line('Ditambah ('.count($detailDitambah).'):');
        if ($detailDitambah === []) {
            $this->line('  (tidak ada)');
        } else {
            foreach ($detailDitambah as $item) {
                $this->line('  + '.$formatTarget($item['nik'])." [{$item['slot']}, {$item['sumber']}]");
            }
        }

        if ($detailDilindungi !== []) {
            $this->line('Dilindungi / dipertahankan ('.count($detailDilindungi).'):');
            foreach ($detailDilindungi as $item) {
                $this->line('  * '.$formatTarget($item['nik'])." ({$item['alasan']})");
            }
        }
    }
}
