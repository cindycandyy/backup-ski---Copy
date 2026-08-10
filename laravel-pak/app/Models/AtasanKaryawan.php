<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AtasanKaryawan extends Model
{
    use HasFactory;

    protected $table = 'atasan_karyawan';

    protected $fillable = [
        'atasan_nik',
        'karyawan_nik',
        'periode',
    ];

    protected $casts = [
        'periode' => 'integer',
    ];

    public function scopeUntukPeriode($query, $periode)
    {
        return $query->where('periode', $periode);
    }
}
