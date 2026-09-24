<?php

namespace App\Http\Requests;

use App\Http\Controllers\SettingController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * Sebelumnya value disimpan sebagai teks bebas, jadi kuartal bisa terisi apa saja
     * dan periode bisa bukan angka -- padahal keduanya dipakai langsung sebagai filter
     * query di Dashboard/KPI/Evidence. Di sini bentuknya dikunci.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'periode' => ['required', 'integer', 'min:2000', 'max:2100'],
            'kuartal' => ['required', Rule::in(SettingController::KUARTAL)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'periode.required' => 'Periode wajib dipilih.',
            'periode.integer' => 'Periode harus berupa tahun (angka).',
            'periode.min' => 'Periode di luar rentang tahun yang wajar.',
            'periode.max' => 'Periode di luar rentang tahun yang wajar.',
            'kuartal.required' => 'Kuartal wajib dipilih.',
            'kuartal.in' => 'Kuartal harus salah satu dari Q1, Q2, Q3, atau Q4.',
        ];
    }
}
