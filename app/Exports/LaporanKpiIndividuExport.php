<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/** Export Excel rekap Laporan KPI Individu -- pola sama persis HasilPenilaianSkiExport. */
class LaporanKpiIndividuExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private Collection $data) {}

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return ['NIK', 'Nama', 'Jabatan', 'Departemen', 'Total Bobot (%)', 'Total Pencapaian (%)'];
    }

    /**
     * @param  array{nik:string,nama:string,jabatan:string,departemen:string,total_bobot:float,total_pencapaian:float}  $row
     */
    public function map($row): array
    {
        return [
            $row['nik'],
            $row['nama'],
            $row['jabatan'],
            $row['departemen'],
            $row['total_bobot'],
            $row['total_pencapaian'],
        ];
    }
}
