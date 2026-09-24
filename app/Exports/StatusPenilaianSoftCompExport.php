<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Export Excel Status Penilaian Soft Competency.
 *
 * Kolom "Sudah Menilai" ikut apa adanya dari layar -- saat ini selalu 0 karena form
 * pengisian nilainya memang belum dibangun (lihat StatusPenilaianSoftCompController).
 */
class StatusPenilaianSoftCompExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private Collection $data) {}

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return ['NIK', 'Nama', 'Jabatan', 'Departemen', 'Jumlah Penilai', 'Sudah Menilai', 'Status'];
    }

    /**
     * @param  array{nik:string,nama:string,jabatan:string,departemen:string,jumlah_penilai:int,sudah_menilai:int,status:string}  $row
     */
    public function map($row): array
    {
        return [
            $row['nik'],
            $row['nama'],
            $row['jabatan'],
            $row['departemen'],
            $row['jumlah_penilai'],
            $row['sudah_menilai'],
            $row['status'] === 'siap' ? 'Siap dinilai' : 'Belum ada penilai',
        ];
    }
}
