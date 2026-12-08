<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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
        'satuan_realisasi',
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

    /** Satuan default/tersimpan untuk input realisasi capaian kuartal. */
    public function satuanSaran(): string
    {
        if ($this->satuan_realisasi !== null && trim($this->satuan_realisasi) !== '') {
            return trim($this->satuan_realisasi);
        }

        $satuan = trim((string) $this->satuan);
        $abaikanSatuan = $satuan === ''
            || $satuan === '-'
            || (bool) preg_match('/^(jumlah|z|hasil\s*\/\s*opini)$/i', $satuan)
            || stripos($satuan, 'reward') !== false
            || stripos($satuan, 'punishment') !== false;

        if (! $abaikanSatuan) {
            if ($satuan === '%' || str_contains($satuan, '%')) {
                return '%';
            }
            if (stripos($satuan, 'kali') !== false) {
                return 'Kali';
            }
            if (stripos($satuan, 'kejadian') !== false) {
                return 'Kejadian';
            }
            if (stripos($satuan, 'lha') !== false) {
                return 'LHA';
            }
            if (stripos($satuan, 'poin') !== false) {
                return 'Poin';
            }
            if (preg_match('/\bper\b/i', $satuan) && preg_match('/\b(rp|rupiah)\b/i', $satuan)) {
                return $satuan;
            }
            if (stripos($satuan, 'bulan') !== false) {
                return 'Bulan';
            }
            if (stripos($satuan, 'waktu') !== false || stripos($satuan, 'h+') !== false || preg_match('/\bhari\b/i', $satuan)) {
                return 'Hari';
            }
            if (preg_match('/\bjam\b/i', $satuan)) {
                return 'Jam';
            }
            if (preg_match('/\b(rp|rupiah)\b/i', $satuan)) {
                return 'Rupiah';
            }

            return $satuan;
        }

        $target = trim((string) $this->target);
        if (str_contains($target, '%')) {
            return '%';
        }
        if (preg_match('/\b(rp|rupiah)/i', $target)) {
            return 'Rupiah';
        }
        if (preg_match('/\bjam\b/i', $target)) {
            return 'Jam';
        }
        if (preg_match('/\bhari\b|h\+/i', $target)) {
            return 'Hari';
        }

        $nama = trim((string) $this->nama);
        if (preg_match('/perjanjian|prosedur|pedoman|dokumen/i', $nama)) {
            return 'Dokumen';
        }
        if (preg_match('/laporan/i', $nama)) {
            return 'Laporan';
        }
        if (preg_match('/biaya|anggaran|pendapatan/i', $nama)) {
            return 'Rupiah';
        }
        if (preg_match('/\bjam\b/i', $nama)) {
            return 'Jam';
        }
        if (preg_match('/\bhari\b/i', $nama)) {
            return 'Hari';
        }

        if (preg_match('/\blha\b/i', $target)) {
            return 'LHA';
        }
        if (preg_match('/\bkali\b/i', $target)) {
            return 'Kali';
        }

        return '%';
    }

    /** Angka prefill target kuartal: hanya untuk target Nihil/Nol (0) atau satuan level yang berulang tiap kuartal. */
    public function targetSaran(): ?float
    {
        $teks = trim((string) $this->target);
        if ($teks === '') {
            return null;
        }

        if (preg_match('/^(nihil|nol)\b/i', $teks)) {
            return 0.0;
        }

        $unit = $this->satuanSaran();
        $berulangTiapKuartal = $unit === '%'
            || strcasecmp($unit, 'Poin') === 0
            || strcasecmp($unit, 'Hari') === 0
            || stripos($unit, ' per ') !== false;

        if (! $berulangTiapKuartal) {
            return null;
        }

        if ($unit === '%') {
            if (preg_match('/^[><=≥≤\s]*(\d+(?:[.,]\d+)?)\s*(?:%|$|\s)/u', $teks, $m)) {
                return (float) str_replace(',', '.', $m[1]);
            }

            return null;
        }

        if (! preg_match('/^\s*[><=≥≤\s]*(\d+(?:[.,]\d+)*)(.*)$/su', $teks, $m)) {
            return null;
        }

        $angkaTeks = $m[1];
        $sisa = ltrim($m[2]);
        if (str_starts_with($sisa, '%')) {
            return null;
        }

        // Ribuan gaya Indonesia (mis. "480.000" -> 480000, "1.250.000,50" -> 1250000.5).
        if (preg_match('/^[1-9]\d{0,2}(?:\.\d{3})+(?:,\d+)?$/', $angkaTeks)) {
            return (float) str_replace(['.', ','], ['', '.'], $angkaTeks);
        }
        if (preg_match('/^\d+,\d+$/', $angkaTeks)) {
            return (float) str_replace(',', '.', $angkaTeks);
        }
        if (preg_match('/^\d+(?:\.\d+)?$/', $angkaTeks)) {
            return (float) $angkaTeks;
        }

        return null;
    }

    /** Apakah konsolidasi KPI ini memakai rata-rata persentase antar kuartal. */
    public function adalahRata(): bool
    {
        return stripos((string) $this->data_konsolidasi, 'rata') !== false;
    }

    /** Apakah target 0 berarti "nol adalah sasaran" (Minimize atau teks target diawali Nihil/Nol). */
    public static function nolAdalahTujuan(?string $polaritas, ?string $targetTeks = null): bool
    {
        return strcasecmp((string) $polaritas, 'Minimize') === 0
            || (bool) preg_match('/^(nihil|nol)\b/i', trim((string) $targetTeks));
    }

    /** Konversi target + realisasi ke persentase capaian (0..100, dibulatkan 2 desimal; null jika tidak ada target terencana & realisasi 0). */
    public static function hitungPersentaseRealisasi(float $target, float $realisasi, ?string $polaritas = 'Maximize', ?string $targetTeks = null): ?float
    {
        if ($target == 0.0) {
            if (self::nolAdalahTujuan($polaritas, $targetTeks)) {
                return $realisasi == 0.0 ? 100.0 : 0.0;
            }

            return $realisasi > 0.0 ? 100.0 : null;
        }

        if (strcasecmp((string) $polaritas, 'Minimize') === 0) {
            $persen = $realisasi <= $target ? 100.0 : ($target / $realisasi * 100.0);
        } else {
            $persen = min(100.0, ($realisasi / $target) * 100.0);
        }

        return round(max(0.0, min(100.0, $persen)), 2);
    }

    public static function skorDariPersentase(float $persen): int
    {
        return match (true) {
            $persen <= 25 => 1,
            $persen <= 50 => 2,
            $persen <= 75 => 3,
            default => 4,
        };
    }

    /** Satuan realisasi terkunci begitu ada kuartal yang sudah dikirim/disetujui (selama satuan tersimpan tidak kosong). */
    public function satuanTerkunci(?int $tahun = null): bool
    {
        if ($this->satuan_realisasi === null || trim($this->satuan_realisasi) === '') {
            return false;
        }

        $baris = $this->relationLoaded('capaianTermasukDraft')
            ? $this->capaianTermasukDraft
            : $this->capaianTermasukDraft()->get();

        if ($tahun !== null) {
            $baris = $baris->where('tahun', $tahun);
        }

        return $baris->contains(
            fn (KpiCapaianKuartal $c) => str_starts_with((string) $c->status_penilaian, 'menunggu_')
                || $c->status_penilaian === 'disetujui'
        );
    }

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

    /** Baris judul sub-KPI (bobot 0) cuma kepala kartu, tidak perlu evidence/penilaian. */
    public static function tanpaBarisJudul(Collection $daftar): Collection
    {
        $rapikan = fn (?string $s) => rtrim(trim(preg_replace('/\s+/', ' ', (string) $s)), ': ');
        $judul = $daftar->pluck('induk')->filter()->map($rapikan);

        return $daftar->reject(fn (self $k) => (float) $k->bobot === 0.0 && $judul->contains($rapikan($k->nama)));
    }

    /**
     * Jumlah KPI utama: sub a, b, c di bawah satu induk dihitung 1; KPI Wajib tidak dihitung.
     * Aturannya sama dengan pakKelompokSubKpi() di public/js/error-helper.js; daftarnya harus sudah berurutan.
     */
    public static function jumlahKpiUtama(iterable $daftar): int
    {
        $rapikan = fn (?string $s) => rtrim(trim(preg_replace('/\s+/', ' ', (string) $s)), ': ');
        $jumlah = 0;
        $g = null;

        foreach ($daftar as $k) {
            if ($k->sub === 'KPI Wajib') {
                continue;
            }
            $huruf = preg_match('/^\s*([a-h])\s*[.)]/i', (string) $k->nama, $m) ? strtolower($m[1]) : null;
            $gabung = $huruf && $g && ($g['huruf']
                ? $g['sub'] === $k->sub && ($g['induk'] && $k->induk ? $g['induk'] === $k->induk : $huruf > $g['huruf'])
                : $k->induk && $rapikan($g['nama']) === $rapikan($k->induk));

            if ($gabung) {
                $g['huruf'] = $huruf;
                $g['induk'] = $g['induk'] ?: $k->induk;
            } else {
                $jumlah++;
                $g = ['sub' => $k->sub, 'huruf' => $huruf, 'induk' => $k->induk, 'nama' => $k->nama];
            }
        }

        return $jumlah;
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
