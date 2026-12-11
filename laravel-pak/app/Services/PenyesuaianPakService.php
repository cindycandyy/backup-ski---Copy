<?php

namespace App\Services;

use App\Models\PenyesuaianPak;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Validasi & penyimpanan penyesuaian justifikasi Nilai PAK (bersama untuk admin dan SVP).
 */
class PenyesuaianPakService
{
    public function __construct(private readonly NilaiPakCalculator $calculator) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{ok: true}|array{ok: false, error: string, errors: array<string, mixed>}
     */
    public function simpan(array $input, string $diubahOleh): array
    {
        $validator = Validator::make($input, [
            'periode' => ['required', 'digits:4'],
            'data' => ['required', 'array', 'min:1'],
            'data.*.nik' => ['required', 'string', 'max:20'],
            'data.*.nilai' => ['required', 'numeric'],
            'data.*.alasan' => ['nullable', 'string', 'max:1000'],
        ], [
            'periode.required' => 'Periode wajib diisi.',
            'periode.digits' => 'Periode harus 4 digit tahun.',
            'data.required' => 'Data penyesuaian wajib diisi.',
            'data.array' => 'Format data penyesuaian tidak valid.',
            'data.min' => 'Minimal harus ada 1 data penyesuaian.',
            'data.*.nik.required' => 'NIK karyawan wajib diisi.',
            'data.*.nilai.required' => 'Nilai penyesuaian wajib diisi.',
            'data.*.nilai.numeric' => 'Nilai penyesuaian harus berupa angka.',
        ]);

        if ($validator->fails()) {
            return [
                'ok' => false,
                'error' => $validator->errors()->first(),
                'errors' => $validator->errors()->toArray(),
            ];
        }

        $validated = $validator->validated();
        $periode = (int) $validated['periode'];
        $items = $validated['data'];

        $niks = collect($items)->pluck('nik')->unique()->values()->all();
        $karyawanByNik = User::whereIn('nik', $niks)
            ->where('aktif', true)
            ->where('akses', '!=', 'admin')
            ->get(['nik', 'nama'])
            ->keyBy('nik');

        $batas = NilaiPakCalculator::BATAS_PENYESUAIAN;
        $errors = [];
        $siapSimpan = [];

        foreach ($items as $item) {
            $nik = (string) $item['nik'];
            $karyawan = $karyawanByNik->get($nik);
            if (! $karyawan) {
                $errors[] = "NIK {$nik} tidak ditemukan atau bukan karyawan aktif non-admin.";

                continue;
            }

            $label = "{$karyawan->nama} ({$nik})";
            $nilaiRaw = (float) $item['nilai'];

            if ($nilaiRaw < -$batas - 1e-9 || $nilaiRaw > $batas + 1e-9) {
                $errors[] = "Nilai penyesuaian untuk {$label} harus antara -".number_format($batas, 2).' dan +'.number_format($batas, 2).'.';

                continue;
            }

            $kelipatan = $nilaiRaw / 0.05;
            if (abs($kelipatan - round($kelipatan)) > 1e-6) {
                $errors[] = "Nilai penyesuaian untuk {$label} harus kelipatan 0.05.";

                continue;
            }

            $nilai = round($nilaiRaw, 2);
            if (abs($nilai) < 1e-9) {
                $nilai = 0.0;
            }

            $alasan = trim((string) ($item['alasan'] ?? ''));
            if ($nilai !== 0.0 && mb_strlen($alasan) < 5) {
                $errors[] = "Alasan penyesuaian untuk {$label} wajib diisi minimal 5 karakter.";

                continue;
            }

            $hasil = $this->calculator->hitungSatuKaryawan($nik, $periode, null);
            if ($hasil['nilai_pak'] === null) {
                $errors[] = "Nilai PAK untuk {$label} belum final sehingga tidak dapat disesuaikan.";

                continue;
            }

            $siapSimpan[] = [
                'nik' => $nik,
                'nilai' => $nilai,
                'alasan' => $alasan,
            ];
        }

        if ($errors !== []) {
            return [
                'ok' => false,
                'error' => $errors[0],
                'errors' => ['data' => $errors],
            ];
        }

        DB::transaction(function () use ($siapSimpan, $periode, $diubahOleh) {
            foreach ($siapSimpan as $baris) {
                if ($baris['nilai'] === 0.0) {
                    PenyesuaianPak::where('nik', $baris['nik'])
                        ->where('periode', $periode)
                        ->delete();

                    continue;
                }

                PenyesuaianPak::updateOrCreate(
                    ['nik' => $baris['nik'], 'periode' => $periode],
                    [
                        'nilai' => $baris['nilai'],
                        'alasan' => $baris['alasan'],
                        'diubah_oleh' => $diubahOleh,
                    ]
                );
            }
        });

        return ['ok' => true];
    }
}
