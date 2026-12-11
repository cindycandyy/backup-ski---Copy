<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanPegawaiRequest extends FormRequest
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
        $pegawai = $this->route('pegawai');

        return [
            'nik' => ['required', 'string', 'max:20', Rule::unique('users', 'nik')->ignore($pegawai?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'departemen_id' => ['required', 'integer', 'exists:departemen,id'],
            'jabatan_id' => ['required', 'integer', 'exists:jabatan,id'],
            'akses' => ['required', 'in:admin,user,ver,atasan'],
            'pengembangan' => ['nullable', 'boolean'],
            'password' => [$pegawai ? 'nullable' : 'required', 'string', 'min:8'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }
}
