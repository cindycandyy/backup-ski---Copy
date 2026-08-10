<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Export Excel tabel Standar KKJ, memakai baris yang sama persis dengan yang
 * ditampilkan StandarSoftCompController::data() di layar.
 */
class StandarSoftCompExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private Collection $data) {}

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return ['Departemen', 'Jabatan', 'Kategori', 'Kompetensi', 'Std'];
    }

    /**
     * @param  array{departemen:string,jabatan:string,tipe:string,kompetensi:string,std:int}  $row
     */
    public function map($row): array
    {
        return [
            $row['departemen'],
            $row['jabatan'],
            $row['tipe'],
            $row['kompetensi'],
            $row['std'],
        ];
    }
}
