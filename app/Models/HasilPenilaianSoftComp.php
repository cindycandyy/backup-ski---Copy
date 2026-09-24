<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilPenilaianSoftComp extends Model
{
    use HasFactory;

    protected $table = 'hasil_penilaian_soft_comp';

    protected $fillable = [
        'nik',
        'periode',
        'soal_soft_comp_id',
        'rerata_soal',
        'kkj_soal',
        'std',
    ];

    protected $casts = [
        'periode' => 'integer',
        'rerata_soal' => 'float',
        'kkj_soal' => 'float',
        'std' => 'integer',
    ];

    public function soal(): BelongsTo
    {
        return $this->belongsTo(SoalSoftComp::class, 'soal_soft_comp_id');
    }
}
