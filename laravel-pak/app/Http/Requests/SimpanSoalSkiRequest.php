<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanSoalSkiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tipe_ski_id' => ['required', 'integer', 'exists:tipe_ski,id'],
            'soal' => ['required', 'string'],
            'iddep' => ['nullable', 'integer'],
            'nik' => ['nullable', 'string', 'max:20'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'periode' => ['required', 'digits:4'],
        ];
    }
}
