<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipeHardComp extends Model
{
    use HasFactory;

    protected $table = 'tipe_hard_comp';

    protected $fillable = [
        'nama',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function soal(): HasMany
    {
        return $this->hasMany(SoalHardComp::class)->orderBy('no_soal');
    }

    public function sesi(): HasMany
    {
        return $this->hasMany(SesiUjianHard::class);
    }
}
