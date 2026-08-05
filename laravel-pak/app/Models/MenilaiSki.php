<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenilaiSki extends Model
{
    use HasFactory;

    protected $table = 'menilai_ski';

    protected $fillable = [
        'nikmenilai',
        'penilai',
        'approver',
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
