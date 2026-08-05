<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilPenilaianSki extends Model
{
    use HasFactory;

    protected $table = 'hasil_penilaian_ski';

    protected $fillable = [
        'nik',
        'periode',
        'quarter',
        'soal_ski_id',
        'nikpenilai',
        'bobot',
    ];

    protected $casts = [
        'periode' => 'integer',
        'bobot' => 'integer',
    ];

    public function soalSki(): BelongsTo
    {
        return $this->belongsTo(SoalSki::class, 'soal_ski_id');
    }
}
