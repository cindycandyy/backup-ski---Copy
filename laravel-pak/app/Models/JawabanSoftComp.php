<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JawabanSoftComp extends Model
{
    use HasFactory;

    protected $table = 'jawaban_soft_comp';

    protected $fillable = [
        'soal_soft_comp_id',
        'jawaban',
        'keterangan',
        'bobot',
        'nourut',
    ];

    protected $casts = [
        'bobot' => 'integer',
        'nourut' => 'integer',
    ];

    public function soal(): BelongsTo
    {
        return $this->belongsTo(SoalSoftComp::class, 'soal_soft_comp_id');
    }
}
