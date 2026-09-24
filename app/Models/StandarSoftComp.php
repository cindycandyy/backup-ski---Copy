<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StandarSoftComp extends Model
{
    use HasFactory;

    protected $table = 'standar_soft_comp';

    protected $fillable = [
        'soal_soft_comp_id',
        'jabatan_id',
        'std',
    ];

    protected $casts = [
        'std' => 'integer',
    ];

    /** Nilai std tertinggi (jabatan paling senior). */
    public const STD_MAKS = 5;

    public function soal(): BelongsTo
    {
        return $this->belongsTo(SoalSoftComp::class, 'soal_soft_comp_id');
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    /**
     * std = 0 berarti "tidak berlaku untuk jabatan ini" dan harus diabaikan seluruh
     * alur skoring (di sistem lama aturan ini muncul sebagai literal `std != 0` yang
     * tersebar di banyak query). Dijadikan scope supaya cukup ditulis sekali.
     */
    public function scopeBerlaku(Builder $query): Builder
    {
        return $query->where('std', '>', 0);
    }

    /**
     * Usulan nilai std berdasarkan jenjang jabatan.
     *
     * PERHATIAN: kedua skala ini berlawanan arah --
     *   jabatan.urutan : 1 = PALING SENIOR (MANAGER=1, KEPALA BAGIAN=2, PELAKSANA=3)
     *   std            : 5 = PALING SENIOR
     * jadi nilainya harus dibalik, bukan disalin.
     *
     * Sistem lama menebak std dari teks nama jabatan (stripos "Manager"/"Kabag"/dst di
     * standard_kkj_add.php). Cara itu sengaja TIDAK diikuti: jabatan yang namanya tidak
     * persis cocok akan diam-diam dapat std=0 alias tidak ikut dinilai sama sekali.
     * Di sini dipakai kolom `urutan` yang memang sudah jadi penanda jenjang resmi.
     *
     * Hasilnya cuma usulan awal -- SDM tetap bisa mengubah std per baris.
     */
    public static function usulanStd(?int $urutanJabatan): int
    {
        if ($urutanJabatan === null || $urutanJabatan < 1) {
            return self::STD_MAKS;
        }

        return max(1, self::STD_MAKS + 1 - $urutanJabatan);
    }
}
