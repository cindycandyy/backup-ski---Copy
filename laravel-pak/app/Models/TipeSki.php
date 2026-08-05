<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipeSki extends Model
{
    use HasFactory;

    protected $table = 'tipe_ski';

    protected $fillable = ['tipe'];

    public function soal(): HasMany
    {
        return $this->hasMany(SoalSki::class, 'tipe_ski_id');
    }
}
