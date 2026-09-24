<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanJabatanRequest extends FormRequest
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
            'departemen_id' => ['required_without:departemen_baru', 'nullable', 'integer', 'exists:departemen,id'],
            'departemen_baru' => ['required_without:departemen_id', 'nullable', 'string', 'max:255'],
            'kode' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1'],
        ];
    }
}
