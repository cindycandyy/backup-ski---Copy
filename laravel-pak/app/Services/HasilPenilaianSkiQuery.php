<?php

namespace App\Services;

use App\Models\HasilPenilaianSki;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Port dari hasilNilaiDownload_ski.php + detailNilai_ski.php.
 *
 * Di kode lama, query-query ini membaca dari SQL VIEW `vw_hasilnilai_ski` (definisi view
 * tidak ditemukan di kode, hanya dipakai). Kolom yang dikonsumsi (nik, periode, quarter,
 * idsoal, penilai) persis sama dengan yang sudah ditangkap tabel `hasil_penilaian_ski`
 * (Irisan 4b) + join ke User untuk field pegawai -- jadi tidak perlu SQL view baru,
 * cukup Eloquent query builder di sini sebagai satu sumber kebenaran.
 */
class HasilPenilaianSkiQuery
{
    private const QUARTERS = ['Q1', 'Q2', 'Q3', 'Q4'];

    /**
     * Rekap rata-rata per pegawai per kuartal + rata-rata tahunan.
     * Port hasilNilaiDownload_ski.php (AVG CASE WHEN quarter=... dari vw_hasilnilai_ski).
     *
     * @return Collection<int, array{nik: string, nama: string, jabatan: string, departemen: string, q1: float, q2: float, q3: float, q4: float, rata2: float}>
     */
    public function rekapPerPegawai(int $periode, ?string $departemen = null): Collection
    {
        $rataPerNikQuarter = HasilPenilaianSki::where('periode', $periode)
            ->selectRaw('nik, quarter, AVG(bobot) as rata2')
            ->groupBy('nik', 'quarter')
            ->get()
            ->groupBy('nik');

        return $rataPerNikQuarter->map(function (Collection $rows, string $nik) {
            $pegawai = User::firstWhere('nik', $nik);
            $perQuarter = $rows->pluck('rata2', 'quarter');

            $nilaiTerisi = [];
            $hasil = ['nik' => $nik, 'nama' => $pegawai->nama ?? '-', 'jabatan' => $pegawai->jabatan ?? '-', 'departemen' => $pegawai->departemen ?? '-'];

            foreach (self::QUARTERS as $q) {
                $nilai = $perQuarter->has($q) ? round((float) $perQuarter->get($q), 2) : 0.0;
                $hasil[strtolower($q)] = $nilai;
                if ($nilai > 0) {
                    $nilaiTerisi[] = $nilai;
                }
            }

            $hasil['rata2'] = count($nilaiTerisi) > 0 ? round(array_sum($nilaiTerisi) / count($nilaiTerisi), 2) : 0.0;

            return $hasil;
        })
            ->when($departemen, fn (Collection $c) => $c->filter(fn ($r) => $r['departemen'] === $departemen))
            ->values();
    }

    /**
     * Rata-rata per kuartal untuk 1 pegawai + rata-rata tahunan.
     * Port detailNilai_ski.php act=pak.
     *
     * @return array{per_kuartal: Collection<int, array{quarter: string, rata2: float}>, rata_tahunan: float}
     */
    public function rataRataPerKuartal(string $nik, int $periode): array
    {
        $perKuartal = HasilPenilaianSki::where('periode', $periode)
            ->where('nik', $nik)
            ->selectRaw('quarter, AVG(bobot) as rata2')
            ->groupBy('quarter')
            ->orderBy('quarter')
            ->get()
            ->map(fn ($r) => ['quarter' => $r->quarter, 'rata2' => round((float) $r->rata2, 2)]);

        $rataTahunan = $perKuartal->count() > 0
            ? round($perKuartal->avg('rata2'), 2)
            : 0.0;

        return ['per_kuartal' => $perKuartal, 'rata_tahunan' => $rataTahunan];
    }

    /**
     * Rincian nilai per soal untuk 1 pegawai+periode+kuartal tertentu.
     * Port detailNilai_ski.php (else branch).
     *
     * @return array{items: Collection<int, array{tipe: string, soal: string, nilai: float}>, total: float, rata2: float}
     */
    public function detailPerSoal(string $nik, int $periode, string $quarter): array
    {
        $rows = HasilPenilaianSki::with('soalSki.tipeSki')
            ->where('periode', $periode)
            ->where('nik', $nik)
            ->where('quarter', $quarter)
            ->get()
            ->sortBy('soal_ski_id');

        $items = $rows->map(fn (HasilPenilaianSki $r) => [
            'tipe' => $r->soalSki->tipeSki->tipe ?? '-',
            'soal' => $r->soalSki->soal ?? '-',
            'nilai' => (float) $r->bobot,
        ])->values();

        $total = $items->sum('nilai');
        $rata2 = $items->count() > 0 ? round($total / $items->count(), 2) : 0.0;

        return ['items' => $items, 'total' => $total, 'rata2' => $rata2];
    }
}
