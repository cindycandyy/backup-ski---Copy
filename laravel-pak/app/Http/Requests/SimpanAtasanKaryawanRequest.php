<?php

namespace App\Http\Requests;

use App\Models\AtasanKaryawan;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SimpanAtasanKaryawanRequest extends FormRequest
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
            'atasan_nik' => ['required', 'string', 'max:20', 'exists:users,nik'],
            'karyawan_nik' => ['required', 'string', 'max:20', 'exists:users,nik'],
            'periode' => ['required', 'digits:4'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $atasanNik = $this->input('atasan_nik');
            $karyawanNik = $this->input('karyawan_nik');
            $periode = $this->input('periode');

            if ($atasanNik === null || $karyawanNik === null || $periode === null) {
                return;
            }

            if ($atasanNik === $karyawanNik) {
                $validator->errors()->add('atasan_nik', 'Atasan tidak boleh sama dengan karyawan yang dinilai.');
            }

            $existing = AtasanKaryawan::where('karyawan_nik', $karyawanNik)
                ->where('periode', $periode)
                ->when($this->route('atasanKaryawan'), fn ($q, $row) => $q->where('id', '!=', $row->id))
                ->exists();

            if ($existing) {
                $validator->errors()->add('karyawan_nik', 'Karyawan ini sudah punya assignment atasan pada periode ini.');
            }
        });
    }
}
