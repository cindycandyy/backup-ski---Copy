<?php

namespace App\Http\Requests;

use App\Models\KpiIndividu;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SimpanKpiIndividuRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi login dicek oleh middleware auth di route, bukan di sini.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'exists:kpi_individu,id'],
            'nama' => ['required', 'string', 'max:255'],
            'definisi' => ['nullable', 'string'],
            'tujuan_kpi' => ['nullable', 'string'],
            'tipe_kpi' => ['required', 'in:Teknis Unit Kerja,Teknis Individu,Kepemimpinan'],
            'bobot' => ['required', 'numeric', 'min:0', 'max:100'],
            'tipe_validitas' => ['required', 'in:ACTIVITY,DOKUMEN,SISTEM'],
            'frekuensi' => ['required', 'in:Yearly,Monthly,Quarterly,Semesteran'],
            'formula_penilaian' => ['nullable', 'string'],
            'periode' => ['required', 'digits:4'],
        ];
    }

    /**
     * Total bobot seluruh KPI milik karyawan+periode ini tidak boleh melebihi 100% --
     * di-cek di sini (bukan cuma per-KPI max:100 di rules()) supaya alokasi yang salah
     * ketahuan saat submit, bukan baru ketahuan manual saat approval.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->filled('periode') || ! $this->filled('bobot')) {
                return;
            }

            $existingTotal = (float) KpiIndividu::where('karyawan_id', $this->user()->nik)
                ->where('periode', $this->input('periode'))
                ->when($this->input('id'), fn ($q, $id) => $q->where('id', '!=', $id))
                ->sum('bobot');

            $bobotBaru = (float) $this->input('bobot');
            $totalSetelah = $existingTotal + $bobotBaru;

            if ($totalSetelah > 100) {
                $sisa = max(0, 100 - $existingTotal);
                $validator->errors()->add(
                    'bobot',
                    "Total bobot KPI Anda akan menjadi ".number_format($totalSetelah, 0)."%, melebihi 100%. Sisa bobot yang tersedia: ".number_format($sisa, 0)."%."
                );
            }
        });
    }
}
