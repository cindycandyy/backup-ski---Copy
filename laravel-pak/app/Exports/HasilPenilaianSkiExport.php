<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Port dari hasilNilaiSKIdownloadExport.php -- kode lama mengirim HTML table dengan
 * header Content-Type palsu (bukan .xlsx asli). Di sini dibuat file Excel sungguhan
 * dari data yang sama persis dipakai HasilPenilaianSkiController::rekap() (JSON).
 */
class HasilPenilaianSkiExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private Collection $data) {}

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return ['NIK', 'Nama', 'Jabatan', 'Departemen', 'Q1', 'Q2', 'Q3', 'Q4', 'Rata-rata'];
    }

    /**
     * @param  array{nik:string,nama:string,jabatan:string,departemen:string,q1:float,q2:float,q3:float,q4:float,rata2:float}  $row
     */
    public function map($row): array
    {
        return [
            $row['nik'],
            $row['nama'],
            $row['jabatan'],
            $row['departemen'],
            $row['q1'],
            $row['q2'],
            $row['q3'],
            $row['q4'],
            $row['rata2'],
        ];
    }
}
