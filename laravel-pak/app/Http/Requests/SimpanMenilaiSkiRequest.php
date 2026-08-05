<?php

namespace App\Http\Requests;

use App\Models\MenilaiSki;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Port validasi bisnis dari menilai_ski_add.php:
 * (a) penilai tidak boleh duplikat (penilai == approver)
 * (b) penilai/approver tidak boleh sama dengan nikmenilai (menilai diri sendiri)
 * (c) nikmenilai belum ada assignment lain di periode yang sama
 * (d) tiap calon penilai dibatasi maksimum 10x menjadi penilai/approver di 1 periode
 */
class SimpanMenilaiSkiRequest extends FormRequest
{
    private const MAX_RATE = 10;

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
            'nikmenilai' => ['required', 'string', 'max:20'],
            'penilai' => ['required', 'string', 'max:20'],
            'approver' => ['nullable', 'string', 'max:20'],
            'periode' => ['required', 'digits:4'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $nikmenilai = $this->input('nikmenilai');
            $penilai = $this->input('penilai');
            $approver = $this->input('approver');
            $periode = $this->input('periode');

            if ($nikmenilai === null || $penilai === null || $periode === null) {
                return;
            }

            $calonPenilai = array_filter([$penilai, $approver]);

            // (a) duplikasi antar penilai
            if (count($calonPenilai) !== count(array_unique($calonPenilai))) {
                $validator->errors()->add('penilai', 'Terdapat duplikasi penilai. Mohon periksa kembali.');
            }

            // (b) tidak boleh menilai diri sendiri
            if (in_array($nikmenilai, $calonPenilai, true)) {
                $validator->errors()->add('penilai', 'Penilai tidak boleh menilai dirinya sendiri.');
            }

            // (c) nikmenilai belum ada assignment lain di periode ini
            $existing = MenilaiSki::where('nikmenilai', $nikmenilai)
                ->where('periode', $periode)
                ->when($this->route('menilai'), fn ($q, $menilai) => $q->where('id', '!=', $menilai->id))
                ->exists();

            if ($existing) {
                $validator->errors()->add('nikmenilai', 'Data pegawai ini sudah ada pada periode ini.');
            }

            // (d) rate-limit: setiap calon penilai maksimum 10x jadi penilai/approver di 1 periode
            foreach ($calonPenilai as $nik) {
                $total = MenilaiSki::where('periode', $periode)
                    ->where(fn ($q) => $q->where('penilai', $nik)->orWhere('approver', $nik))
                    ->when($this->route('menilai'), fn ($q, $menilai) => $q->where('id', '!=', $menilai->id))
                    ->count();

                if ($total >= self::MAX_RATE) {
                    $validator->errors()->add('penilai', "Penilai dengan NIK {$nik} sudah mencapai batas maksimal ".self::MAX_RATE.' kali sebagai penilai.');
                    break;
                }
            }
        });
    }
}
