<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenilaianSoftComp extends Model
{
    use HasFactory;

    protected $table = 'penilaian_soft_comp';

    protected $primaryKey = 'idpenilaian';

    protected $fillable = [
        'nikpenilai',
        'nik',
        'tgl',
        'status',
        'periode',
        'tersimpan',
    ];

    protected $casts = [
        'periode' => 'integer',
        'tgl' => 'datetime',
    ];

    public function detail(): HasMany
    {
        return $this->hasMany(PenilaianDetailSoftComp::class, 'penilaian_soft_comp_id', 'idpenilaian');
    }

    public function isTersimpan(): bool
    {
        return $this->tersimpan === 'y';
    }
}
