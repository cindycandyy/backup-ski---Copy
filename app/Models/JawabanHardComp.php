<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JawabanHardComp extends Model
{
    use HasFactory;

    protected $table = 'jawaban_hard_comp';

    /**
     * Poin bawaan untuk satu jawaban benar. Sistem lama memakai 5 poin x 20 soal = 100
     * (lihat hardc.php:90 yang membagi total nilai dengan 5 untuk mendapat jumlah benar).
     * Dipakai sebagai nilai awal di form, bukan patokan mati -- admin boleh mengubah.
     */
    public const POIN_BENAR = 5;

    protected $fillable = [
        'soal_hard_comp_id',
        'jawaban',
        'nilai',
        'nourut',
    ];

    protected $casts = [
        'nilai' => 'integer',
        'nourut' => 'integer',
    ];

    public function soal(): BelongsTo
    {
        return $this->belongsTo(SoalHardComp::class, 'soal_hard_comp_id');
    }
}
