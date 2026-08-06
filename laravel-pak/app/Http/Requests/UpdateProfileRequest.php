<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi dicek oleh middleware auth di route -- user hanya bisa edit profil sendiri.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'password_lama' => ['nullable', 'required_with:password_baru', 'string'],
            'password_baru' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];
    }
}
