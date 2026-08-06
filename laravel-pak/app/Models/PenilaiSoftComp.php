<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenilaiSoftComp extends Model
{
    use HasFactory;

    protected $table = 'penilai_soft_comp';

    protected $fillable = [
        'nik',
        'periode',
        'penilai_1',
        'penilai_2',
        'penilai_3',
        'penilai_4',
        'penilai_5',
        'penilai_6',
        'penilai_7',
        'penilai_8',
    ];

    protected $casts = [
        'periode' => 'integer',
    ];

    public const SLOT_KEYS = [
        'penilai_1', 'penilai_2', 'penilai_3', 'penilai_4',
        'penilai_5', 'penilai_6', 'penilai_7', 'penilai_8',
    ];

    public function scopeUntukPeriode($query, $periode)
    {
        return $query->where('periode', $periode);
    }
}
