<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiCapaianKuartal extends Model
{
    use HasFactory;

    protected $table = 'kpi_capaian_kuartal';

    protected $fillable = [
        'kpi_individu_id',
        'kuartal',
        'tahun',
        'persentase_capaian',
        'dokumen_pendukung',
        'tanggal_upload',
        'diupload_oleh',
    ];

    protected $casts = [
        'persentase_capaian' => 'decimal:2',
        'tahun' => 'integer',
        'tanggal_upload' => 'datetime',
    ];

    public function kpiIndividu(): BelongsTo
    {
        return $this->belongsTo(KpiIndividu::class, 'kpi_individu_id');
    }
}
