<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanKpiIndividuRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi login dicek oleh middleware auth di route, bukan di sini.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'exists:kpi_individu,id'],
            'nama' => ['required', 'string', 'max:255'],
            'definisi' => ['nullable', 'string'],
            'tujuan_kpi' => ['nullable', 'string'],
            'tipe_kpi' => ['required', 'in:Teknis Unit Kerja,Teknis Individu,Kepemimpinan'],
            'bobot' => ['required', 'numeric', 'min:0', 'max:100'],
            'tipe_validitas' => ['required', 'in:ACTIVITY,DOKUMEN,SISTEM'],
            'formula_penilaian' => ['nullable', 'string'],
            'periode' => ['required', 'digits:4'],
        ];
    }
}
