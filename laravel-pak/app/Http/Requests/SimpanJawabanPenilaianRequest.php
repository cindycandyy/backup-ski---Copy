<?php

namespace App\Http\Requests;

use App\Models\JawabanSki;
use App\Models\StandarPegSki;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SimpanJawabanPenilaianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'soal_ski_id' => ['required', 'integer', 'exists:soal_ski,id'],
            'jawaban_ski_id' => ['required', 'integer', 'exists:jawaban_ski,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $soalId = $this->input('soal_ski_id');
            $jawabanId = $this->input('jawaban_ski_id');
            $penilaian = $this->route('penilaian');

            if (! $soalId || ! $jawabanId || ! $penilaian) {
                return;
            }

            // jawaban yang dipilih harus benar-benar opsi milik soal yang dimaksud
            $jawabanValid = JawabanSki::where('id', $jawabanId)->where('soal_ski_id', $soalId)->exists();
            if (! $jawabanValid) {
                $validator->errors()->add('jawaban_ski_id', 'Jawaban yang dipilih tidak sesuai dengan soal.');
            }

            // soal harus termasuk standar pegawai yang sedang dinilai di sesi ini
            $soalValid = StandarPegSki::where('soal_ski_id', $soalId)
                ->where('nik', $penilaian->nik)
                ->where('periode', $penilaian->periode)
                ->exists();
            if (! $soalValid) {
                $validator->errors()->add('soal_ski_id', 'Soal ini bukan bagian dari standar SKI pegawai yang dinilai.');
            }
        });
    }
}
