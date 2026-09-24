<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JawabanSesiHard extends Model
{
    use HasFactory;

    protected $table = 'jawaban_sesi_hard';

    protected $fillable = [
        'sesi_ujian_hard_id',
        'soal_hard_comp_id',
        'jawaban_hard_comp_id',
        'nilai',
    ];

    protected $casts = [
        'nilai' => 'integer',
    ];

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiUjianHard::class, 'sesi_ujian_hard_id');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(SoalHardComp::class, 'soal_hard_comp_id');
    }
}
