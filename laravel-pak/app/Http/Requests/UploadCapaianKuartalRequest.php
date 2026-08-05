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
            'tahun' => ['required', 'digits:4'],
            'persentase_capaian' => ['required', 'numeric', 'min:0', 'max:100'],
            'dokumen_pendukung' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,xls,xlsx', 'max:5120'],
        ];
    }
}
