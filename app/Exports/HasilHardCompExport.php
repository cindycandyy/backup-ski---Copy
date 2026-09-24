<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Export Excel rekap nilai Hard Competency, dari data yang sama persis dipakai
 * HasilHardCompController::rekap() (JSON) -- angka di layar & di file selalu sama.
 */
class HasilHardCompExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private Collection $data) {}

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return ['NIK', 'Nama', 'Jabatan', 'Departemen', 'Jumlah Set', 'Total Nilai', 'Nilai KKJ', 'PAK (10%)', 'Kategori'];
    }

    /**
     * @param  array{nik:string,nama:string,jabatan:string,departemen:string,jml_set:int,total_nilai:float,nilai_kkj:float,pak:float,kategori:array{huruf:string,label:string}}  $row
     */
    public function map($row): array
    {
        return [
            $row['nik'],
            $row['nama'],
            $row['jabatan'],
            $row['departemen'],
            $row['jml_set'],
            $row['total_nilai'],
            $row['nilai_kkj'],
            $row['pak'],
            $row['kategori']['huruf'].' ('.$row['kategori']['label'].')',
        ];
    }
}
