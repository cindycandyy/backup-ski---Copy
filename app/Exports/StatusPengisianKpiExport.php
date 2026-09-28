<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/** Export Excel status pengisian KPI, satu baris per karyawan -- pola sama LaporanKpiIndividuExport. */
class StatusPengisianKpiExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private Collection $data) {}

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return ['NIK', 'Nama', 'Jabatan', 'Departemen', 'Status KPI'];
    }

    /**
     * @param  array{nik:string,nama:string,jabatan:string,departemen:string,sudah_isi:bool}  $row
     */
    public function map($row): array
    {
        return [
            $row['nik'],
            $row['nama'],
            $row['jabatan'],
            $row['departemen'],
            $row['sudah_isi'] ? 'Sudah Input' : 'Belum Input',
        ];
    }
}
