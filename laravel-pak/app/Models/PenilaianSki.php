<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenilaianSki extends Model
{
    use HasFactory;

    protected $table = 'penilaian_ski';

    protected $primaryKey = 'idpenilaian';

    protected $fillable = [
        'nikpenilai',
        'nik',
        'tgl',
        'status',
        'periode',
        'quarter',
        'tersimpan',
        'verifikasi',
        'verifikator',
        'tgl_verifikasi',
        'catatan_pengembalian',
        'dikembalikan_oleh',
    ];

    protected $casts = [
        'periode' => 'integer',
        'tgl' => 'datetime',
        'tgl_verifikasi' => 'datetime',
    ];

    public function detail(): HasMany
    {
        return $this->hasMany(PenilaianDetailSki::class, 'penilaian_ski_id', 'idpenilaian');
    }

    public function isTersimpan(): bool
    {
        return $this->tersimpan === 'y';
    }

    public function isVerified(): bool
    {
        return $this->verifikasi === 'y';
    }
}
