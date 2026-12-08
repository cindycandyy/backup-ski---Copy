<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiCapaianKuartal extends Model
{
    use HasFactory;

    protected $table = 'kpi_capaian_kuartal';

    protected $fillable = [
        'kpi_individu_id',
        'kuartal',
        'bulan',
        'tahun',
        'persentase_capaian',
        'target_angka',
        'realisasi',
        'dokumen_pendukung',
        'tanggal_upload',
        'diupload_oleh',
        'klaim_skor',
        'catatan_karyawan',
        'status_penilaian',
        'skor_final',
        'dinilai_oleh',
        'disetujui_oleh',
        'catatan_atasan_2',
        'catatan_pengembalian',
        'dikembalikan_oleh',
    ];

    protected $casts = [
        'persentase_capaian' => 'decimal:2',
        'target_angka' => 'decimal:2',
        'realisasi' => 'decimal:2',
        'tahun' => 'integer',
        'bulan' => 'integer',
        'tanggal_upload' => 'datetime',
        'klaim_skor' => 'integer',
        'skor_final' => 'integer',
    ];

    /** Draft = belum dikirim karyawan: tersembunyi dari SEMUA pembaca (atasan, admin, laporan, skor). */
    protected static function booted(): void
    {
        static::addGlobalScope('terkirim', fn (Builder $q) => $q->where($q->qualifyColumn('status_penilaian'), '!=', 'draft'));
    }

    public function kpiIndividu(): BelongsTo
    {
        return $this->belongsTo(KpiIndividu::class, 'kpi_individu_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(KpiCapaianDokumen::class, 'kpi_capaian_kuartal_id')->orderBy('urutan');
    }

    /**
     * Nama file evidence, dari tabel baru (multi-file) -- fallback ke kolom lama
     * dokumen_pendukung kalau child table kosong (data lama sebelum migrasi multi-file).
     *
     * @return list<string>
     */
    public function namaFileDokumen(): array
    {
        $dariTabelBaru = $this->dokumen->pluck('nama_file')->all();

        if (count($dariTabelBaru) > 0) {
            return $dariTabelBaru;
        }

        return $this->dokumen_pendukung ? [$this->dokumen_pendukung] : [];
    }
}
