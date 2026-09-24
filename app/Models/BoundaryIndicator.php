<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BoundaryIndicator extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'boundary_indicator';

    protected $fillable = [
        'nama',
        'reward_punishment',
        'keterangan',
        'urutan',
        'is_aktif',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'created_at' => 'datetime',
    ];

    public function statusKaryawan(): HasMany
    {
        return $this->hasMany(BoundaryIndicatorKaryawan::class, 'boundary_indicator_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', 'y');
    }
}
