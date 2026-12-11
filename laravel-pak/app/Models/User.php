<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Login pakai NIK (bukan email), mengikuti pola pegawai2 di sistem lama.
     */
    public function username(): string
    {
        return 'nik';
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nik',
        'nama',
        'jabatan',
        'departemen',
        'iddep',
        'departemen_id',
        'jabatan_id',
        'akses',
        'password',
        'password_migrated',
        'aktif',
        'pengembangan',
        'foto',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'password_migrated' => 'boolean',
            'aktif' => 'boolean',
            'pengembangan' => 'boolean',
        ];
    }

    public function hasRole(string $role): bool
    {
        return $this->akses === $role;
    }

    public function adalahSvp(): bool
    {
        return $this->hasRole('atasan') && \App\Services\NilaiPakCalculator::jabatanAdalahSvp($this->jabatan);
    }

    /** Cek apakah jabatan termasuk pimpinan (SVP / VP termasuk Pj./Pjs.; AVP bukan pimpinan). */
    public static function jabatanAdalahPimpinan(?string $jabatan): bool
    {
        return (bool) preg_match('/^(?:Pjs?\.\s*)?(?:SVP|VP)\b/i', (string) ($jabatan ?? ''));
    }

    public function adalahPimpinan(): bool
    {
        return self::jabatanAdalahPimpinan($this->jabatan);
    }

    /** Cek apakah jabatan termasuk Direksi (Direktur Utama, Direktur Operasi, Direktur Keuangan, dst.). */
    public static function jabatanAdalahDireksi(?string $jabatan): bool
    {
        return (bool) preg_match('/^Direktur\b/i', (string) ($jabatan ?? ''));
    }

    public function adalahDireksi(): bool
    {
        return $this->hasRole('atasan') && self::jabatanAdalahDireksi($this->jabatan);
    }

    /** Nama jabatan untuk disimpan/ditampilkan; peserta Program Pengembangan diberi akhiran. */
    public function namaJabatanTampil(?string $nama): ?string
    {
        return $nama !== null && $this->pengembangan ? $nama.' (Pengembangan)' : $nama;
    }

    public function departemenRef(): BelongsTo
    {
        return $this->belongsTo(Departemen::class, 'departemen_id');
    }

    public function jabatanRef(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_id');
    }
}
