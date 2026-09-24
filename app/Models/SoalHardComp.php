<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoalHardComp extends Model
{
    use HasFactory;

    protected $table = 'soal_hard_comp';

    protected $fillable = [
        'tipe_hard_comp_id',
        'no_soal',
        'soal',
        'aktif',
    ];

    protected $casts = [
        'no_soal' => 'integer',
        'aktif' => 'boolean',
    ];

    public function tipe(): BelongsTo
    {
        return $this->belongsTo(TipeHardComp::class, 'tipe_hard_comp_id');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(JawabanHardComp::class)->orderBy('nourut');
    }
}
