<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log immutable tiap keputusan approve/reject/kembalikan di kedua rantai (target KPI &
 * capaian). Dibuat krn kolom catatan_penolakan/catatan_pengembalian di tabel utama
 * di-overwrite null tiap kali status berubah lagi -- riwayat sebelumnya hilang tanpa ini.
 */
class KpiRiwayatApproval extends Model
{
    public $timestamps = false;

    protected $table = 'kpi_riwayat_approval';

    protected $fillable = [
        'kpi_individu_id',
        'kpi_capaian_kuartal_id',
        'fase',
        'aksi',
        'tingkat',
        'oleh',
        'catatan',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function kpiIndividu(): BelongsTo
    {
        return $this->belongsTo(KpiIndividu::class, 'kpi_individu_id');
    }

    public function kpiCapaianKuartal(): BelongsTo
    {
        return $this->belongsTo(KpiCapaianKuartal::class, 'kpi_capaian_kuartal_id');
    }
}
