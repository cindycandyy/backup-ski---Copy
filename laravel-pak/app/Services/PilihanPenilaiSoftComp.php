<?php

namespace App\Services;

use App\Models\AtasanKaryawan;
use App\Models\PenilaiSoftComp;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 3 pilihan lintas departemen (se-direktorat, kecuali SVP/VP yang boleh sesama level lintas direktorat;
 * kandidat sesama level jabatan SVP/VP/AVP ditampilkan terpisah),
 * maksimal 2 orang dari departemen yang sama. "Pilihan" = penilai lintas departemen yang bukan
 * atasan langsung dari pegawai yang dinilai pada periode tersebut, termasuk yang ditambah admin.
 */
class PilihanPenilaiSoftComp
{
    public const JATAH = 3;

    public const MAKS_PER_DEPARTEMEN = 2;

    public const MAKS_DIPILIH = 3;

    public const MAKS_TUGAS = 8;

    public const MULAI_PERIODE = 2026;

    /**
     * Tentukan level jabatan (SVP / VP / AVP) dari teks kolom users.jabatan.
     * Jabatan setara dianggap satu level: SVP = SPM = Staf Utama; VP = Staf Madya.
     * Awalan "Pj."/"Pjs." diabaikan ("Pjs. VP" = "VP").
     */
    public function levelPimpinan(User $user): ?string
    {
        $jabatan = trim((string) $user->jabatan);

        if ($jabatan === '' || ! preg_match('/^(?:Pjs?\.\s*)?(SVP|SPM|Staff?\s+Utama|VP|Staff?\s+Madya|AVP)\b/i', $jabatan, $m)) {
            return null;
        }

        return match (true) {
            (bool) preg_match('/^(SVP|SPM|Staff?\s+Utama)$/i', $m[1]) => 'SVP',
            (bool) preg_match('/^(VP|Staff?\s+Madya)$/i', $m[1]) => 'VP',
            default => 'AVP',
        };
    }

    /** Daftar jabatan yang setara dengan level hasil levelPimpinan(), untuk keterangan di layar. */
    public function jabatanSetara(?string $level): ?string
    {
        return ['SVP' => 'SVP, SPM, Staf Utama', 'VP' => 'VP, Staf Madya', 'AVP' => 'AVP'][$level] ?? null;
    }

    /** Berapa orang lagi yang masih bisa & harus dipilih (0 kalau kandidat habis). */
    public function sisa(User $saya, int $periode): int
    {
        $jatah = $this->sisaJatah($saya, $periode);

        return $jatah > 0 ? min($jatah, $this->semuaKandidat($saya, $periode)->count()) : 0;
    }

    /** Maksimal 2 pilihan per departemen; boleh lebih hanya kalau departemen lain sudah tidak punya calon. */
    public function kandidat(User $saya, int $periode): Collection
    {
        $semua = $this->semuaKandidat($saya, $periode);
        $sudah = $this->pilihanSaya($saya, $periode)
            ->filter(fn (User $u) => $u->departemen_id !== null)
            ->countBy('departemen_id')
            ->filter(fn ($n) => $n >= self::MAKS_PER_DEPARTEMEN)->keys();
        $baru = $semua->reject(fn (User $u) => $u->departemen_id !== null && $sudah->contains($u->departemen_id))->values();

        return $baru->isNotEmpty() ? $baru : $semua;
    }

    /**
     * Seluruh kandidat sesama level pimpinan (SVP/VP/AVP) yang masih bisa dipilih, tidak diacak.
     * SVP/VP: dari direktorat mana pun. AVP: se-direktorat. Kosong kalau penilai bukan SVP/VP/AVP
     * atau jatah pilihannya sudah habis.
     */
    public function kandidatSesamaLevel(User $saya, int $periode): Collection
    {
        $level = $this->levelPimpinan($saya);
        if (! $level || $this->sisaJatah($saya, $periode) < 1) {
            return collect();
        }

        return $this->kandidat($saya, $periode)
            ->filter(fn (User $u) => $this->levelPimpinan($u) === $level)
            ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    private function semuaKandidat(User $saya, int $periode): Collection
    {
        $rows = PenilaiSoftComp::where('periode', $periode)->get()->keyBy('nik');
        $dept = User::pluck('departemen_id', 'nik');
        $atasan = AtasanKaryawan::where('periode', $periode)->get(['karyawan_nik', 'atasan_nik'])
            ->groupBy('karyawan_nik')->map->pluck('atasan_nik');

        $calon = $this->seDirektorat($saya, $periode)->with('departemenRef')->get()->toBase();

        return $calon
            ->filter(fn (User $u) => $this->bisaDipilih($saya, $u, $rows->get($u->nik), $dept, $atasan->get($u->nik, collect())))
            ->values();
    }

    /** @return string|null pesan error, null kalau berhasil */
    public function pilih(User $saya, string $nik, int $periode): ?string
    {
        $target = $this->cariTargetEligible($saya, $nik, $periode);
        if (! $target || $periode < self::MULAI_PERIODE || $saya->akses === 'admin') {
            return 'Pegawai ini tidak bisa dipilih.';
        }

        // Di LUAR transaksi: SELECT biasa sebelum lock akan membekukan snapshot REPEATABLE READ.
        PenilaiSoftComp::firstOrCreate(['nik' => $nik, 'periode' => $periode]);

        return DB::transaction(function () use ($saya, $target, $periode) {
            // Urutan lock tetap: pemilih (cegah dobel klik lewat jatah), lalu baris target (cegah rebutan slot terakhir).
            User::whereKey($saya->id)->lockForUpdate()->first();
            $row = PenilaiSoftComp::where('nik', $target->nik)->where('periode', $periode)->lockForUpdate()->first();

            if ($this->sisaJatah($saya, $periode) < 1) {
                return 'Jatah pilihan Anda sudah habis.';
            }

            $atasanTarget = AtasanKaryawan::where('periode', $periode)->where('karyawan_nik', $target->nik)->pluck('atasan_nik');
            if (! $this->bisaDipilih($saya, $target, $row, User::pluck('departemen_id', 'nik'), $atasanTarget)) {
                return 'Orang ini sudah tidak bisa dipilih (kuotanya penuh). Silakan acak lagi.';
            }
            if (! $this->kandidat($saya, $periode)->contains('nik', $target->nik)) {
                return 'Maksimal '.self::MAKS_PER_DEPARTEMEN.' orang dari departemen yang sama. Silakan pilih dari departemen lain.';
            }

            $slot = collect(PenilaiSoftComp::SLOT_KEYS)->first(fn ($k) => empty($row->{$k}));
            $row->update([$slot => $saya->nik]);

            return null;
        }, 3);
    }

    private function sisaJatah(User $saya, int $periode): int
    {
        if ($periode < self::MULAI_PERIODE || $saya->akses === 'admin') {
            return 0;
        }

        $dinilai = PenilaiSoftComp::where('periode', $periode)->dinilaiOleh($saya->nik)->where('nik', '!=', $saya->nik)->pluck('nik');

        return max(0, min(self::JATAH - $this->pilihanSaya($saya, $periode)->count(), self::MAKS_TUGAS - $dinilai->count()));
    }

    /** Pegawai lintas departemen (bukan anggota tim) yang sudah ada di daftar nilai saya. */
    private function pilihanSaya(User $saya, int $periode): Collection
    {
        $dinilai = PenilaiSoftComp::where('periode', $periode)->dinilaiOleh($saya->nik)->where('nik', '!=', $saya->nik)->pluck('nik');
        $bawahan = AtasanKaryawan::where('atasan_nik', $saya->nik)->where('periode', $periode)->pluck('karyawan_nik');

        return User::whereIn('nik', $dinilai->diff($bawahan))
            ->when(
                $saya->departemen_id !== null,
                fn ($q) => $q->where(fn ($w) => $w->whereNull('departemen_id')->orWhere('departemen_id', '!=', $saya->departemen_id))
            )
            ->get();
    }

    private function kandidatDasar(User $saya, int $periode)
    {
        $bawahan = AtasanKaryawan::where('atasan_nik', $saya->nik)->where('periode', $periode)->pluck('karyawan_nik');

        return User::where('aktif', true)
            ->where('akses', '!=', 'admin')
            ->where('nik', '!=', $saya->nik)
            ->when(! User::jabatanAdalahDireksi($saya->jabatan), fn ($q) => $q->where(fn ($w) => $w->whereNull('jabatan')->orWhere('jabatan', 'not like', 'Direktur %'))) // direksi hanya dinilai sesama direksi
            ->when(
                $saya->departemen_id !== null,
                fn ($q) => $q->where(fn ($w) => $w->whereNull('departemen_id')->orWhere('departemen_id', '!=', $saya->departemen_id))
            )
            ->whereNotIn('nik', $bawahan);
    }

    /**
     * Calon se-direktorat. Penilai SVP/VP (dan setaranya) juga boleh memilih sesama level di direktorat mana pun,
     * karena jumlah SVP/VP per direktorat terlalu sedikit.
     */
    private function seDirektorat(User $saya, int $periode)
    {
        $direktorat = $saya->departemenRef?->direktorat_id;
        $level = $this->levelPimpinan($saya);
        $sesamaLevel = in_array($level, ['SVP', 'VP'], true)
            ? User::where('aktif', true)->get(['nik', 'jabatan'])->filter(fn (User $u) => $this->levelPimpinan($u) === $level)->pluck('nik')
            : collect();

        return $this->kandidatDasar($saya, $periode)->where(function ($q) use ($direktorat, $sesamaLevel) {
            $q->whereRaw('1 = 0')
                ->when($direktorat, fn ($w) => $w->orWhereHas('departemenRef', fn ($d) => $d->where('direktorat_id', $direktorat)))
                ->when($sesamaLevel->isNotEmpty(), fn ($w) => $w->orWhereIn('nik', $sesamaLevel));
        });
    }

    private function cariTargetEligible(User $saya, string $nik, int $periode): ?User
    {
        return $this->seDirektorat($saya, $periode)->where('nik', $nik)->first();
    }

    private function bisaDipilih(User $saya, User $target, ?PenilaiSoftComp $row, Collection $dept, Collection $atasanTarget): bool
    {
        $penilai = collect(PenilaiSoftComp::SLOT_KEYS)->map(fn ($k) => $row?->{$k})->filter();
        $dipilih = $penilai->filter(fn ($nik) => ! $atasanTarget->contains($nik)
            && $dept->has($nik)
            && ($target->departemen_id === null || $dept->get($nik) !== $target->departemen_id));

        return ! $penilai->contains($saya->nik)
            && $penilai->count() < count(PenilaiSoftComp::SLOT_KEYS)
            && $dipilih->count() < self::MAKS_DIPILIH;
    }
}
