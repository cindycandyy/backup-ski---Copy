<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JawabanSki extends Model
{
    use HasFactory;

    protected $table = 'jawaban_ski';

    protected $fillable = [
        'soal_ski_id',
        'jawaban',
        'bobot',
        'nourut',
    ];

    protected $casts = [
        'bobot' => 'integer',
        'nourut' => 'integer',
    ];

    public function soalSki(): BelongsTo
    {
        return $this->belongsTo(SoalSki::class, 'soal_ski_id');
    }
}
