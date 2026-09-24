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
        'sub',
        'tipe_kpi',
        'target',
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
        'no_urut' => 'integer',
        'periode' => 'integer',
        'skor_atasan' => 'integer',
        'skor_atasan_2' => 'integer',
    ];

    public function capaianKuartal(): HasMany
    {
        return $this->hasMany(KpiCapaianKuartal::class, 'kpi_individu_id');
    }

    // status = siklus-hidup record (aktif/nonaktif), status_approval = alur approval
    // karyawan->atasan->admin. KPI baru yang masih menunggu/ditolak dikecualikan dari skor
    // di sini -- satu titik ini otomatis dibaca KpiScoreCalculator::hitungTotalKaryawan().
    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif')->where('status_approval', 'aktif');
    }

    public function scopeUntukKaryawanPeriode($query, string $nik, $periode)
    {
        return $query->where('karyawan_id', $nik)->where('periode', $periode);
    }
}
