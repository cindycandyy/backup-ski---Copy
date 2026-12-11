<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        'selesai_at',
        'selesai_oleh',
    ];

    protected $casts = [
        'periode' => 'integer',
        'selesai_at' => 'datetime',
    ];

    public function penyelesai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'selesai_oleh', 'nik');
    }

    public function sudahSelesai(): bool
    {
        return $this->selesai_at !== null;
    }

    public function formatTanggalSelesai(): ?string
    {
        return $this->selesai_at?->copy()->locale('id')->translatedFormat('d M Y, H:i');
    }

    /**
     * @return array{selesai_at: string, selesai_tanggal: string, selesai_oleh: ?string, selesai_oleh_nama: ?string}|null
     */
    public function infoSelesai(?string $namaPenyelesai = null): ?array
    {
        if (! $this->sudahSelesai()) {
            return null;
        }

        $nama = $namaPenyelesai ?? ($this->relationLoaded('penyelesai') ? $this->penyelesai?->nama : null);
        if ($nama === null && $this->selesai_oleh) {
            $nama = User::where('nik', $this->selesai_oleh)->value('nama');
        }

        return [
            'selesai_at' => $this->selesai_at->toIso8601String(),
            'selesai_tanggal' => (string) $this->formatTanggalSelesai(),
            'selesai_oleh' => $this->selesai_oleh,
            'selesai_oleh_nama' => $nama,
        ];
    }
}
