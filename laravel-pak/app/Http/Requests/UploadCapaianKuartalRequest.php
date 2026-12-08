<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesFileSignature;
use App\Models\KpiCapaianKuartal;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UploadCapaianKuartalRequest extends FormRequest
{
    use ValidatesFileSignature;

    private const MIME_DIIZINKAN = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'image/jpeg',
        'image/png',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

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
            'kpi_individu_id' => ['required', 'integer', 'exists:kpi_individu,id'],
            'kuartal' => ['required', 'in:Q1,Q2,Q3,Q4'],
            'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'digits:4'],
            'realisasi' => ['nullable', 'numeric', 'min:0'],
            'target_angka' => ['nullable', 'required_with:realisasi', 'numeric', 'min:0'],
            'satuan_realisasi' => ['nullable', 'required_with:realisasi', 'string', 'max:30'],
            'persentase_capaian' => ['nullable', 'required_without:realisasi', 'numeric', 'min:0', 'max:100'],
            // saat revisi/ubah draft, file lama tetap dipakai; upload baru MENAMBAH, hapus_dokumen membuang yang dipilih
            'hapus_dokumen' => ['nullable', 'array'],
            'hapus_dokumen.*' => ['string'],
            'dokumen_pendukung' => [$this->punyaDokumenLama() ? 'nullable' : 'required', 'array', 'min:1', 'max:10'],
            'dokumen_pendukung.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png,xls,xlsx', 'max:5120'],
            'klaim_skor' => ['nullable', 'required_without:realisasi', 'integer', 'min:1', 'max:4'],
            'catatan_karyawan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    private function punyaDokumenLama(): bool
    {
        return KpiCapaianKuartal::withoutGlobalScope('terkirim')
            ->where('kpi_individu_id', $this->integer('kpi_individu_id'))
            ->where('kuartal', $this->input('kuartal'))
            ->where('tahun', $this->integer('tahun'))
            ->where('bulan', $this->input('bulan'))
            ->whereIn('status_penilaian', ['draft', 'dikembalikan'])
            ->whereHas('dokumen')
            ->exists();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach ($this->file('dokumen_pendukung') ?? [] as $i => $file) {
                if ($file && $pesan = $this->tolakJikaSignatureTidakCocok($file, self::MIME_DIIZINKAN)) {
                    $validator->errors()->add("dokumen_pendukung.{$i}", $pesan);
                }
            }
        });
    }
}
