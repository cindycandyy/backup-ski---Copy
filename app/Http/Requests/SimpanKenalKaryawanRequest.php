<?php

namespace App\Http\Requests;

use App\Models\KenalKaryawan;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SimpanKenalKaryawanRequest extends FormRequest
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
            'nik_a' => ['required', 'string', 'max:20', 'exists:users,nik'],
            'nik_b' => ['required', 'string', 'max:20', 'exists:users,nik'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $nikA = $this->input('nik_a');
            $nikB = $this->input('nik_b');

            if ($nikA === null || $nikB === null) {
                return;
            }

            if ($nikA === $nikB) {
                $validator->errors()->add('nik_b', 'Karyawan tidak boleh kenal dengan dirinya sendiri.');

                return;
            }

            [$a, $b] = KenalKaryawan::urutkan($nikA, $nikB);
            $existing = KenalKaryawan::where('nik_a', $a)->where('nik_b', $b)->exists();

            if ($existing) {
                $validator->errors()->add('nik_b', 'Pasangan karyawan ini sudah tercatat kenal.');
            }
        });
    }
}
