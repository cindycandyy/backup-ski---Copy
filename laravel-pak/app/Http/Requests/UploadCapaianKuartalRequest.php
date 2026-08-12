<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadCapaianKuartalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kpi_individu_id' => ['required', 'integer', 'exists:kpi_individu,id'],
            'kuartal' => ['required', 'in:Q1,Q2,Q3,Q4'],
            'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'digits:4'],
            'persentase_capaian' => ['required', 'numeric', 'min:0', 'max:100'],
            'dokumen_pendukung' => ['nullable', 'array', 'max:10'],
            'dokumen_pendukung.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png,xls,xlsx', 'max:5120'],
            'klaim_skor' => ['required', 'integer', 'min:1', 'max:4'],
            'catatan_karyawan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
