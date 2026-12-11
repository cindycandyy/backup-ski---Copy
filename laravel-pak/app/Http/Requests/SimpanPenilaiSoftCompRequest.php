<?php

namespace App\Http\Requests;

use App\Models\PenilaiSoftComp;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SimpanPenilaiSoftCompRequest extends FormRequest
{
    /** Maks berapa kali 1 NIK boleh muncul sbg penilai di seluruh baris pada 1 periode (beda dari 8 slot per baris). */
    private const MAX_JADI_PENILAI = 8;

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
            'nik' => ['required', 'string', 'max:20', 'exists:users,nik'],
            'periode' => ['required', 'digits:4'],
            'penilai_1' => ['nullable', 'string', 'max:20', 'exists:users,nik'],
            'penilai_2' => ['nullable', 'string', 'max:20', 'exists:users,nik'],
            'penilai_3' => ['nullable', 'string', 'max:20', 'exists:users,nik'],
            'penilai_4' => ['nullable', 'string', 'max:20', 'exists:users,nik'],
            'penilai_5' => ['nullable', 'string', 'max:20', 'exists:users,nik'],
            'penilai_6' => ['nullable', 'string', 'max:20', 'exists:users,nik'],
            'penilai_7' => ['nullable', 'string', 'max:20', 'exists:users,nik'],
            'penilai_8' => ['nullable', 'string', 'max:20', 'exists:users,nik'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $nik = $this->input('nik');
            $periode = $this->input('periode');

            if ($nik === null || $periode === null) {
                return;
            }

            $slot = collect(PenilaiSoftComp::SLOT_KEYS)
                ->mapWithKeys(fn ($key) => [$key => $this->input($key)])
                ->filter();

            // Penilai tidak boleh menilai dirinya sendiri
            if ($slot->contains($nik)) {
                $validator->errors()->add('penilai_1', 'Penilai tidak boleh menilai dirinya sendiri.');
            }

            // Direksi hanya boleh dinilai sesama direksi
            if (User::jabatanAdalahDireksi(User::where('nik', $nik)->value('jabatan'))) {
                $bukanDireksi = User::whereIn('nik', $slot->values())->get()
                    ->reject(fn (User $u) => User::jabatanAdalahDireksi($u->jabatan));
                if ($bukanDireksi->isNotEmpty()) {
                    $validator->errors()->add('penilai_1', 'Direksi hanya dinilai oleh sesama direksi, bukan oleh staf.');
                }
            }

            // Tidak boleh duplikat NIK antar slot dalam 1 baris
            if ($slot->count() !== $slot->unique()->count()) {
                $validator->errors()->add('penilai_1', 'Terdapat duplikasi penilai. Mohon periksa kembali.');
            }

            // nik yang dinilai belum ada assignment lain di periode ini
            $existing = PenilaiSoftComp::where('nik', $nik)
                ->where('periode', $periode)
                ->when($this->route('penilaiSoftComp'), fn ($q, $row) => $q->where('id', '!=', $row->id))
                ->exists();

            if ($existing) {
                $validator->errors()->add('nik', 'Data pegawai ini sudah ada pada periode ini.');
            }

            // Cap: 1 NIK maksimum jadi penilai (di slot manapun) MAX_JADI_PENILAI kali per periode.
            foreach ($slot->unique() as $nikPenilai) {
                $total = PenilaiSoftComp::where('periode', $periode)
                    ->when($this->route('penilaiSoftComp'), fn ($q, $row) => $q->where('id', '!=', $row->id))
                    ->where(function ($q) use ($nikPenilai) {
                        foreach (PenilaiSoftComp::SLOT_KEYS as $key) {
                            $q->orWhere($key, $nikPenilai);
                        }
                    })
                    ->count();

                if ($total >= self::MAX_JADI_PENILAI) {
                    $validator->errors()->add('penilai_1', "Penilai {$nikPenilai} sudah mencapai batas maksimum ".self::MAX_JADI_PENILAI." kali menjadi penilai pada periode ini.");
                }
            }
        });
    }
}
