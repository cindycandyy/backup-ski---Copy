<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Port dari hasilNilaidownloadExport.php -- kode lama mengirim HTML table dengan
 * header Content-Type palsu (bukan .xlsx asli). Di sini dibuat file Excel sungguhan
 * dari data yang sama persis dipakai HasilPenilaianSoftCompController::rekap() (JSON).
 */
class HasilPenilaianSoftCompExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private Collection $data) {}

    public function collection(): Collection
    {
        return $this->data;
    }

    public function headings(): array
    {
        return ['NIK', 'Nama', 'Jabatan', 'Departemen', 'Rata-rata', 'Nilai Soft Comp', 'PAK 20%', 'Grade'];
    }

    /**
     * @param  array{nik:string,nama:string,jabatan:string,departemen:string,rata_total:float,nilai_kkj:float,pak_20:float,grade:string}  $row
     */
    public function map($row): array
    {
        return [
            $row['nik'],
            $row['nama'],
            $row['jabatan'],
            $row['departemen'],
            $row['rata_total'],
            $row['nilai_kkj'],
            $row['pak_20'],
            $row['grade'],
        ];
    }
}
