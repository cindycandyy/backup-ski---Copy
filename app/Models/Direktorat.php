<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Direktorat extends Model
{
    protected $table = 'direktorat';

    protected $fillable = [
        'nama',
    ];

    public function departemen(): HasMany
    {
        return $this->hasMany(Departemen::class);
    }
}
