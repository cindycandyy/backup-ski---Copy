<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenilaianDetailSoftComp extends Model
{
    use HasFactory;

    protected $table = 'penilaian_detail_soft_comp';

    protected $fillable = [
        'penilaian_soft_comp_id',
        'soal_soft_comp_id',
        'jawaban_soft_comp_id',
        'bobot',
    ];

    protected $casts = [
        'bobot' => 'integer',
    ];

    public function penilaianSoftComp(): BelongsTo
    {
        return $this->belongsTo(PenilaianSoftComp::class, 'penilaian_soft_comp_id', 'idpenilaian');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(SoalSoftComp::class, 'soal_soft_comp_id');
    }

    public function jawaban(): BelongsTo
    {
        return $this->belongsTo(JawabanSoftComp::class, 'jawaban_soft_comp_id');
    }
}
