<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Export Excel Laporan Penilaian Gabungan (PAK), dari data yang sama persis dipakai
 * LaporanNilaiPakController::rekap() (JSON) -- angka di layar & di file selalu sama.
 */
class LaporanNilaiPakExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private Collection $data) {}

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'NIK', 'Nama', 'Jabatan', 'Departemen',
            'KPI (%)', 'Kontribusi KPI (70%)',
            'Soft Comp (0-5)', 'Kontribusi Soft Comp (20%)',
            'Hard Comp (0-4)', 'Kontribusi Hard Comp (10%)',
            'Nilai PAK', 'Penyesuaian', 'Nilai Akhir', 'Justifikasi', 'Kategori',
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function map($row): array
    {
        $kategoriAkhir = $row['kategori_akhir'] ?? $row['kategori'];
        $nilaiAkhir = array_key_exists('nilai_akhir', $row) ? $row['nilai_akhir'] : $row['nilai_pak'];
        $penyesuaian = $row['nilai_pak'] === null ? '-' : (float) ($row['penyesuaian'] ?? 0.0);

        return [
            $row['nik'],
            $row['nama'],
            $row['jabatan'],
            $row['departemen'],
            $row['kpi_persen'] ?? '-',
            $row['kpi_kontribusi'] ?? '-',
            $row['soft_nilai_kkj'] ?? '-',
            $row['soft_kontribusi'],
            $row['hard_nilai_kkj'] ?? '-',
            $row['hard_kontribusi'],
            $row['nilai_pak'] ?? 'Belum Final',
            $penyesuaian,
            $nilaiAkhir ?? 'Belum Final',
            $row['justifikasi'] ?? '-',
            $kategoriAkhir['huruf'].' ('.$kategoriAkhir['label'].')',
        ];
    }
}
