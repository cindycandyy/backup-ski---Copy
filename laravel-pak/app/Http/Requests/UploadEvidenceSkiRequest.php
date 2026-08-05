<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadEvidenceSkiRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi login dicek middleware auth di route; kepemilikan/approval dicek di controller.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'soal_ski_id' => ['required', 'integer', 'exists:soal_ski,id'],
            'periode' => ['required', 'digits:4'],
            'nama_file' => ['nullable', 'string', 'max:255'],
            // Ekstensi sesuai validasi NYATA di uploadJawaban_ski.php/ski2.php lama
            // (end($temp)=='pdf'||'xls'||'xlsx') -- bukan daftar lengkap $allowTypes yang tak terpakai penuh.
            'file' => ['required', 'file', 'mimes:pdf,xls,xlsx', 'max:33792'],
        ];
    }
}
