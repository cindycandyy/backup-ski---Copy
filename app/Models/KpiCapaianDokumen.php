<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiCapaianDokumen extends Model
{
    use HasFactory;

    protected $table = 'kpi_capaian_dokumen';

    protected $fillable = [
        'kpi_capaian_kuartal_id',
        'nama_file',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function capaianKuartal(): BelongsTo
    {
        return $this->belongsTo(KpiCapaianKuartal::class, 'kpi_capaian_kuartal_id');
    }
}
