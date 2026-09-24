<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermintaanWaktuHard extends Model
{
    use HasFactory;

    protected $table = 'permintaan_waktu_hard';

    protected $fillable = [
        'nik',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'alasan',
        'status',
        'catatan_admin',
        'diproses_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nik', 'nik');
    }

    /**
     * Apakah $nik sedang berada dalam jendela tanggal+jam yang disetujui SEKARANG. Query
     * at-request-time (bukan flag yang dicek sekali lalu disimpan) -- begitu jam berlalu,
     * otomatis false lagi tanpa perlu job/cron pembersih, sesuai keputusan user.
     */
    public static function approvedUntukSekarang(string $nik): bool
    {
        return self::where('nik', $nik)
            ->where('status', 'disetujui')
            ->whereDate('tanggal', now()->toDateString())
            ->where('jam_mulai', '<=', now()->format('H:i'))
            ->where('jam_selesai', '>=', now()->format('H:i'))
            ->exists();
    }
}
