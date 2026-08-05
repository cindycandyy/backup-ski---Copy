<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenilaianDetailSki extends Model
{
    use HasFactory;

    protected $table = 'penilaian_detail_ski';

    protected $fillable = [
        'penilaian_ski_id',
        'soal_ski_id',
        'jawaban_ski_id',
        'bobot',
    ];

    protected $casts = [
        'bobot' => 'integer',
    ];

    public function penilaianSki(): BelongsTo
    {
        return $this->belongsTo(PenilaianSki::class, 'penilaian_ski_id', 'idpenilaian');
    }

    public function soalSki(): BelongsTo
    {
        return $this->belongsTo(SoalSki::class, 'soal_ski_id');
    }

    public function jawabanSki(): BelongsTo
    {
        return $this->belongsTo(JawabanSki::class, 'jawaban_ski_id');
    }
}
