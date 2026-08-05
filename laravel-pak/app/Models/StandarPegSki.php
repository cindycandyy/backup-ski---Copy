<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StandarPegSki extends Model
{
    use HasFactory;

    protected $table = 'standarpeg_ski';

    protected $fillable = [
        'soal_ski_id',
        'nik',
        'nama_jabatan',
        'periode',
        'iddep',
        'app',
        'penjelasan',
    ];

    protected $casts = [
        'periode' => 'integer',
    ];

    public function soalSki(): BelongsTo
    {
        return $this->belongsTo(SoalSki::class, 'soal_ski_id');
    }

    public function scopeUntukPegawaiPeriode($query, string $nik, $periode)
    {
        return $query->where('nik', $nik)->where('periode', $periode);
    }

    public function isApproved(): bool
    {
        return $this->app === 'y';
    }
}
