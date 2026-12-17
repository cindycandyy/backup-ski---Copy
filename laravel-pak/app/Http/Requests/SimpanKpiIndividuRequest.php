<?php

namespace App\Http\Requests;

use App\Models\KpiIndividu;
use App\Models\User;
use App\Services\BobotLabaBersih;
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
            'bobot' => ['required_without:sub_kpi', 'numeric', 'min:0', 'max:100'],
            // Sub KPI (a., b., ...) hanya untuk KPI baru; maksimal a-h.
            'sub_kpi' => $this->filled('id') ? ['prohibited'] : ['sometimes', 'array', 'max:8'],
            'sub_kpi.*.nama' => ['required', 'string', 'max:250'],
            'sub_kpi.*.bobot' => ['required', 'numeric', 'min:0', 'max:100'],
            'sub_kpi.*.target' => ['nullable', 'string', 'max:255'],
            'tipe_validitas' => ['required', 'in:ACTIVITY,DOKUMEN,KEDUANYA'],
            'frekuensi' => ['required', 'in:Yearly,Quarterly,Semesteran'],
            'formula_penilaian' => ['nullable', 'string'],
            'kriteria_penilaian' => ['nullable', 'string'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'polaritas' => ['sometimes', 'required', 'in:Maximize,Minimize'],
            'data_konsolidasi' => ['nullable', 'string', 'max:100'],
            'data_producer' => ['nullable', 'string', 'max:255'],
            'target' => ['nullable', 'string', 'max:255'],
            'kriteria_skor_4' => ['nullable', 'string', 'max:255'],
            'kriteria_skor_3' => ['nullable', 'string', 'max:255'],
            'kriteria_skor_2' => ['nullable', 'string', 'max:255'],
            'kriteria_skor_1' => ['nullable', 'string', 'max:255'],
            'periode' => ['required', 'digits:4'],
        ];
    }

    public function attributes(): array
    {
        return ['sub_kpi.*.nama' => 'nama sub KPI', 'sub_kpi.*.bobot' => 'bobot sub KPI', 'sub_kpi.*.target' => 'target sub KPI'];
    }

    /** Bobot yang akan ditambahkan: jumlah bobot sub KPI kalau ada, selain itu bobot KPI-nya. */
    public function bobotDiajukan(): float
    {
        return $this->filled('sub_kpi')
            ? array_sum(array_map('floatval', array_column((array) $this->input('sub_kpi'), 'bobot')))
            : (float) $this->input('bobot');
    }

    /** Buat KPI baru; kalau ada sub, satu baris per sub ("a. ...", "b. ...") dengan induk = nama KPI. */
    public function buatKpi(string $nik, string $status): KpiIndividu
    {
        $validated = $this->validated();
        $data = [
            ...collect($validated)->except(['id', 'sub_kpi'])->toArray(),
            'karyawan_id' => $nik,
            'status_approval' => $status,
        ];

        if (empty($validated['sub_kpi'])) {
            return KpiIndividu::create($data);
        }

        return collect(array_values($validated['sub_kpi']))->map(fn (array $s, int $i) => KpiIndividu::create([
            ...$data,
            'induk' => $validated['nama'],
            'nama' => chr(ord('a') + $i).'. '.preg_replace('/^\s*[a-h]\s*[.)]\s+/i', '', $s['nama']),
            'bobot' => $s['bobot'],
            'target' => $s['target'] ?? null,
        ]))->first();
    }

    /**
     * karyawan_id yg dicek HARUS ikut route param {nik} kalau ada (endpoint
     * Admin\KpiIndividuAdminController -- admin mengelola KPI karyawan lain), bukan
     * selalu NIK yg login -- kalau tetap pakai $this->user()->nik, cap 100% dihitung
     * dari bobot KPI milik admin sendiri (biasanya 0) shg cap bocor total di jalur admin.
     */
    public function karyawanNikUntukCapBobot(): string
    {
        return $this->route('nik') ?? $this->user()->nik;
    }

    /**
     * Total bobot seluruh KPI milik karyawan+periode ini tidak boleh melebihi 100% --
     * di-cek di sini (bukan cuma per-KPI max:100 di rules()) supaya alokasi yang salah
     * ketahuan saat submit, bukan baru ketahuan manual saat approval. Ini cek "cepat" di
     * luar lock -- TIDAK cukup sendirian utk cegah race 2 submit bersamaan, lihat
     * cekCapBobotTerkunci() yg controller panggil ulang di dalam DB transaction+lock
     * sblm insert/update final.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->filled('periode') || (! $this->filled('bobot') && ! $this->filled('sub_kpi'))) {
                return;
            }

            $pesan = $this->cekCapBobot($this->karyawanNikUntukCapBobot(), (int) $this->input('periode'), $this->bobotDiajukan(), $this->input('id'));

            if ($pesan) {
                $validator->errors()->add('bobot', $pesan);
            }

            $nikKaryawan = $this->karyawanNikUntukCapBobot();
            $jabatan = User::where('nik', $nikKaryawan)->value('jabatan');
            $pesanLaba = BobotLabaBersih::pesanKetidaksesuaian((string) $this->input('nama'), $this->bobotDiajukan(), $jabatan, $nikKaryawan);

            if ($pesanLaba) {
                $validator->errors()->add('bobot', $pesanLaba);
            }
        });
    }

    /**
     * Dipakai withValidator() (cek cepat, sblm lock) DAN controller (cek final, DI DALAM
     * DB transaction + lockForUpdate pd baris kpi_individu karyawan+periode ybs) -- tanpa
     * pengecekan ulang yg terkunci ini, dua submit hampir bersamaan bisa sama-sama lolos
     * cek "cepat" (baca total lama sblm keduanya commit) dan jumlah bobot akhir melebihi 100%.
     */
    public function cekCapBobot(string $karyawanNik, int $periode, float $bobotBaru, ?int $kecualikanId = null): ?string
    {
        $existingTotal = (float) KpiIndividu::where('karyawan_id', $karyawanNik)
            ->where('periode', $periode)
            ->when($kecualikanId, fn ($q, $id) => $q->where('id', '!=', $id))
            ->sum('bobot');

        $totalSetelah = $existingTotal + $bobotBaru;

        if ($totalSetelah > 100) {
            $sisa = max(0, 100 - $existingTotal);

            return "Total bobot KPI Anda akan menjadi ".number_format($totalSetelah, 0)."%, melebihi 100%. Sisa bobot yang tersedia: ".number_format($sisa, 0)."%.";
        }

        return null;
    }
}
