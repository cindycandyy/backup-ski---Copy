<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiPunishmentReward extends Model
{
    protected $table = 'kpi_punishment_reward';

    protected $fillable = [
        'karyawan_id',
        'periode',
        'tipe',
        'persen',
        'alasan',
        'diberikan_oleh',
    ];

    protected $casts = [
        'periode' => 'integer',
        'persen' => 'integer',
    ];

    /** karyawan_id NULL = berlaku ke semua karyawan yang tidak punya record khusus sendiri. */
    public function scopeUntukKaryawanPeriode($query, string $nik, $periode)
    {
        return $query->where('periode', $periode)->where(fn ($q) => $q->where('karyawan_id', $nik)->orWhereNull('karyawan_id'));
    }
}
