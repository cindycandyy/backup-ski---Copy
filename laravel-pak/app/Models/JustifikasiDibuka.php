<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JustifikasiDibuka extends Model
{
    public const JENIS_STAF = 'staf';

    public const JENIS_PIMPINAN = 'pimpinan';

    public const NIK_PIMPINAN = '*';

    protected $table = 'justifikasi_dibuka';

    protected $fillable = [
        'jenis',
        'nik_svp',
        'periode',
        'dibuka_oleh',
    ];

    protected $casts = [
        'periode' => 'integer',
    ];
}
