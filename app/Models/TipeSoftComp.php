<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipeSoftComp extends Model
{
    use HasFactory;

    protected $table = 'tipe_soft_comp';

    protected $fillable = [
        'nama',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    /**
     * Kategori "Kompetensi Inti" diperlakukan khusus: soal di kategori ini otomatis
     * tercentang untuk semua jabatan saat menambah standar (ikut sistem lama, yang
     * memakai idtipe=1 sebagai penanda). Di sini dicocokkan lewat nama supaya tidak
     * bergantung pada id yang bisa berbeda antar lingkungan.
     */
    public const NAMA_INTI = 'Kompetensi Inti';

    public function isInti(): bool
    {
        return $this->nama === self::NAMA_INTI;
    }

    public function soal(): HasMany
    {
        return $this->hasMany(SoalSoftComp::class);
    }
}
