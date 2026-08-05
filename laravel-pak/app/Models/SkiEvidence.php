<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkiEvidence extends Model
{
    use HasFactory;

    protected $table = 'ski_evidence';

    protected $fillable = [
        'soal_ski_id',
        'nik',
        'periode',
        'nama_file',
        'file_path',
        'uploaded_by',
    ];

    protected $casts = [
        'periode' => 'integer',
    ];

    public function soalSki(): BelongsTo
    {
        return $this->belongsTo(SoalSki::class, 'soal_ski_id');
    }

    public function scopeUntukSoalNikPeriode($query, int $soalSkiId, ?string $nik, $periode)
    {
        return $query->where('soal_ski_id', $soalSkiId)
            ->where('nik', $nik)
            ->where('periode', $periode);
    }
}
