<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanStandarSkiRequest extends FormRequest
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
            'soal_ski_id' => ['required', 'integer', 'exists:soal_ski,id'],
            'iddep' => ['required', 'integer'],
            'nik' => ['required', 'string', 'max:20'],
        ];
    }
}
