<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoalSoftComp extends Model
{
    use HasFactory;

    protected $table = 'soal_soft_comp';

    protected $fillable = [
        'tipe_soft_comp_id',
        'kompetensi',
        'deskripsi',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function tipe(): BelongsTo
    {
        return $this->belongsTo(TipeSoftComp::class, 'tipe_soft_comp_id');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(JawabanSoftComp::class)->orderBy('nourut');
    }

    public function standar(): HasMany
    {
        return $this->hasMany(StandarSoftComp::class);
    }
}
