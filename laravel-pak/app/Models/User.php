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
        ];
    }

    public function hasRole(string $role): bool
    {
        return $this->akses === $role;
    }

    /** Direktur/Direktur Utama -- akses='atasan' sama seperti SVP/VP, dibedakan via jabatan.urutan=1 (lihat ImportPegawai.php). */
    public function isDirektur(): bool
    {
        return $this->hasRole('atasan') && $this->jabatanRef?->urutan === 1;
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
