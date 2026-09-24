<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Relasi "kenal" antar 2 karyawan -- permanen (tidak per-periode), dipakai sbg syarat
 * eligibility penilai Soft Comp saat lintas departemen. Sama departemen otomatis eligible
 * tanpa perlu baris di sini (lihat KenalKaryawan::kenal()).
 */
class KenalKaryawan extends Model
{
    protected $table = 'kenal_karyawan';

    protected $fillable = [
        'nik_a',
        'nik_b',
    ];

    /**
     * Urutkan 2 NIK secara konsisten supaya 1 pasangan selalu tersimpan sbg 1 baris,
     * terlepas dari urutan input.
     *
     * @return array{0: string, 1: string}
     */
    public static function urutkan(string $nikA, string $nikB): array
    {
        return $nikA <= $nikB ? [$nikA, $nikB] : [$nikB, $nikA];
    }

    public static function tambah(string $nikA, string $nikB): self
    {
        [$a, $b] = self::urutkan($nikA, $nikB);

        return self::firstOrCreate(['nik_a' => $a, 'nik_b' => $b]);
    }

    /**
     * Apakah 2 karyawan eligible saling menilai (dari sisi "kenal"):
     * - sama departemen: otomatis true, tidak perlu baris kenal_karyawan.
     * - beda departemen tapi 1 direktorat: butuh baris kenal_karyawan eksplisit.
     * - beda direktorat: false, kecuali ada baris kenal_karyawan (override manual admin).
     */
    public static function kenal(string $nikA, string $nikB): bool
    {
        if ($nikA === $nikB) {
            return false;
        }

        $userA = User::where('nik', $nikA)->first(['departemen_id']);
        $userB = User::where('nik', $nikB)->first(['departemen_id']);

        if ($userA && $userB && $userA->departemen_id !== null && $userA->departemen_id === $userB->departemen_id) {
            return true;
        }

        [$a, $b] = self::urutkan($nikA, $nikB);

        return self::where('nik_a', $a)->where('nik_b', $b)->exists();
    }
}
