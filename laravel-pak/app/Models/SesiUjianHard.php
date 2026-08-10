<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiUjianHard extends Model
{
    use HasFactory;

    protected $table = 'sesi_ujian_hard';

    /** Durasi pengerjaan satu set soal, dalam menit (sistem lama: kerja_hard.php:14). */
    public const DURASI_MENIT = 15;

    protected $fillable = [
        'nik',
        'tipe_hard_comp_id',
        'periode',
        'waktu_mulai',
        'waktu_akhir',
        'status',
    ];

    protected $casts = [
        'periode' => 'integer',
        'waktu_mulai' => 'datetime',
        'waktu_akhir' => 'datetime',
    ];

    public function tipe(): BelongsTo
    {
        return $this->belongsTo(TipeHardComp::class, 'tipe_hard_comp_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nik', 'nik');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(JawabanSesiHard::class);
    }
}
