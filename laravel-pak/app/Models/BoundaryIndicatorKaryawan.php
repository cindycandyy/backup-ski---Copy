<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoundaryIndicatorKaryawan extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'boundary_indicator_karyawan';

    protected $fillable = [
        'boundary_indicator_id',
        'karyawan_id',
        'periode',
        'status',
        'catatan',
        'updated_by',
    ];

    protected $casts = [
        'periode' => 'integer',
        'updated_at' => 'datetime',
    ];

    public function boundaryIndicator(): BelongsTo
    {
        return $this->belongsTo(BoundaryIndicator::class, 'boundary_indicator_id');
    }
}
