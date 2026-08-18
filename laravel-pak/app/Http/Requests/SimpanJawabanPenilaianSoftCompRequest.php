<?php

namespace App\Http\Requests;

use App\Models\JawabanSoftComp;
use App\Models\StandarSoftComp;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SimpanJawabanPenilaianSoftCompRequest extends FormRequest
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
            'soal_soft_comp_id' => ['required', 'integer', 'exists:soal_soft_comp,id'],
            'jawaban_soft_comp_id' => ['required', 'integer', 'exists:jawaban_soft_comp,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $soalId = $this->input('soal_soft_comp_id');
            $jawabanId = $this->input('jawaban_soft_comp_id');
            $penilaian = $this->route('penilaian');

            if (! $soalId || ! $jawabanId || ! $penilaian) {
                return;
            }

            // jawaban yang dipilih harus benar-benar opsi milik soal yang dimaksud
            $jawabanValid = JawabanSoftComp::where('id', $jawabanId)->where('soal_soft_comp_id', $soalId)->exists();
            if (! $jawabanValid) {
                $validator->errors()->add('jawaban_soft_comp_id', 'Jawaban yang dipilih tidak sesuai dengan soal.');
            }

            // soal harus termasuk standar yang berlaku utk jabatan pegawai yang sedang dinilai
            $jabatanId = User::firstWhere('nik', $penilaian->nik)?->jabatan_id;
            $soalValid = StandarSoftComp::berlaku()
                ->where('soal_soft_comp_id', $soalId)
                ->where('jabatan_id', $jabatanId)
                ->exists();
            if (! $soalValid) {
                $validator->errors()->add('soal_soft_comp_id', 'Soal ini bukan bagian dari standar KKJ pegawai yang dinilai.');
            }
        });
    }
}
