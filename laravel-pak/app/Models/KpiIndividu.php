<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiIndividu extends Model
{
    use HasFactory;

    protected $table = 'kpi_individu';

    protected $fillable = [
        'karyawan_id',
        'no_urut',
        'nama',
        'induk',
        'sub',
        'tipe_kpi',
        'target',
        'satuan',
        'kriteria_penilaian',
        'data_konsolidasi',
        'data_producer',
        'bobot',
        'polaritas',
        'tipe_cascade',
        'tipe_target_bulanan',
        'frekuensi',
        'definisi',
        'tujuan_kpi',
        'tipe_validitas',
        'formula_penilaian',
        'kriteria_skor_4',
        'kriteria_skor_3',
        'kriteria_skor_2',
        'kriteria_skor_1',
        'status',
        'status_approval',
        'skor_atasan',
        'skor_atasan_2',
        'disetujui_atasan_2_oleh',
        'catatan_atasan_2',
        'catatan_penolakan',
        'ditolak_oleh',
        'periode',
    ];

    protected $casts = [
        'bobot' => 'decimal:2',
        'periode' => 'integer',
        'skor_atasan' => 'integer',
        'skor_atasan_2' => 'integer',
    ];

    public function capaianKuartal(): HasMany
    {
        return $this->hasMany(KpiCapaianKuartal::class, 'kpi_individu_id');
    }

    /** Hanya untuk halaman milik karyawan sendiri. */
    public function capaianTermasukDraft(): HasMany
    {
        return $this->capaianKuartal()->withoutGlobalScope('terkirim');
    }

    // status = siklus-hidup record (aktif/nonaktif), status_approval = alur approval
    // karyawan->atasan->admin. KPI baru yang masih menunggu/ditolak dikecualikan dari skor
    // di sini -- satu titik ini otomatis dibaca KpiScoreCalculator::hitungTotalKaryawan().
    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif')->where('status_approval', 'aktif');
    }

    /** KPI Wajib dibuat otomatis: tidak diisi karyawan dan tidak disetujui/dinilai atasan. */
    public function scopeBukanWajib($query)
    {
        return $query->where(fn ($q) => $q->whereNull('sub')->orWhere('sub', '!=', 'KPI Wajib'));
    }

    public function scopeUntukKaryawanPeriode($query, string $nik, $periode)
    {
        return $query->where('karyawan_id', $nik)->where('periode', $periode);
    }

    // no_urut string (bisa "6a"/"10") -- MySQL CAST("6a" AS UNSIGNED) = 6, jadi urutkan
    // angkanya dulu (biar "10" tidak nyelip sebelum "2" spt sort string biasa), suffix
    // huruf jadi tie-breaker lewat kolom aslinya ("6" sebelum "6a").
    public function scopeUrutNoUrut($query)
    {
        return $query
            ->orderByRaw('CAST(no_urut AS UNSIGNED) ASC')
            ->orderBy('no_urut');
    }
}
