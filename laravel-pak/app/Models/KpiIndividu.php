<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiIndividu extends Model
{
    use HasFactory;

    protected $table = 'kpi_individu';

    protected $fillable = [
        'karyawan_id',
        'no_urut',
        'nama',
        'sub',
        'tipe_kpi',
        'target',
        'bobot',
        'polaritas',
        'tipe_cascade',
        'tipe_target_bulanan',
        'frekuensi',
        'definisi',
        'tujuan_kpi',
        'tipe_validitas',
        'formula_penilaian',
        'status',
        'periode',
    ];

    protected $casts = [
        'bobot' => 'decimal:2',
        'no_urut' => 'integer',
        'periode' => 'integer',
    ];

    public function capaianKuartal(): HasMany
    {
        return $this->hasMany(KpiCapaianKuartal::class, 'kpi_individu_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    public function scopeUntukKaryawanPeriode($query, string $nik, $periode)
    {
        return $query->where('karyawan_id', $nik)->where('periode', $periode);
    }
}
