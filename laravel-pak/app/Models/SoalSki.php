<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoalSki extends Model
{
    use HasFactory;

    protected $table = 'soal_ski';

    protected $fillable = [
        'periode',
        'soal',
        'tipe_ski_id',
        'iddep',
        'nik',
        'jabatan',
    ];

    protected $casts = [
        'periode' => 'integer',
    ];

    public function tipeSki(): BelongsTo
    {
        return $this->belongsTo(TipeSki::class, 'tipe_ski_id');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(JawabanSki::class, 'soal_ski_id')->orderBy('nourut');
    }

    public function standarPeg(): HasMany
    {
        return $this->hasMany(StandarPegSki::class, 'soal_ski_id');
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(SkiEvidence::class, 'soal_ski_id');
    }

    public function scopeUntukPeriode($query, $periode)
    {
        return $query->where('periode', $periode);
    }
}
