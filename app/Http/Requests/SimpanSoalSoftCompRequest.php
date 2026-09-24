<?php

namespace App\Http\Requests;

use App\Models\SoalSoftComp;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SimpanSoalSoftCompRequest extends FormRequest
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
            'tipe_soft_comp_id' => ['required', 'integer', 'exists:tipe_soft_comp,id'],
            'kompetensi' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipe_soft_comp_id.required' => 'Kategori kompetensi wajib dipilih.',
            'tipe_soft_comp_id.exists' => 'Kategori kompetensi yang dipilih tidak ditemukan.',
            'kompetensi.required' => 'Nama kompetensi wajib diisi.',
            'deskripsi.required' => 'Teks pertanyaan wajib diisi.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $kompetensi = $this->input('kompetensi');

            if ($kompetensi === null) {
                return;
            }

            // Nama kompetensi dipakai sebagai label di tabel Standar KKJ -- kalau kembar,
            // SDM tidak bisa membedakan baris mana yang mana saat menyusun standar.
            $kembar = SoalSoftComp::where('kompetensi', $kompetensi)
                ->when($this->route('soal'), fn ($q, $row) => $q->where('id', '!=', $row->id))
                ->exists();

            if ($kembar) {
                $validator->errors()->add('kompetensi', 'Nama kompetensi ini sudah dipakai soal lain.');
            }
        });
    }
}
