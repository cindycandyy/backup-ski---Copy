<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenyesuaianPak extends Model
{
    protected $table = 'penyesuaian_pak';

    protected $fillable = [
        'nik',
        'periode',
        'nilai',
        'alasan',
        'diubah_oleh',
    ];

    protected $casts = [
        'periode' => 'integer',
        'nilai' => 'float',
    ];
}
