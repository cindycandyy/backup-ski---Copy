<?php

namespace Database\Seeders;

use App\Models\JawabanSoftComp;
use App\Models\PenilaiSoftComp;
use App\Models\PenilaianDetailSoftComp;
use App\Models\PenilaianSoftComp;
use App\Models\StandarSoftComp;
use App\Models\User;
use App\Services\OutlierCalculator;
use App\Services\SoftKkjScoreCalculator;
use Illuminate\Database\Seeder;

/**
 * DATA DUMMY untuk development lokal -- BUKAN data produksi.
 * Membuat 1 assignment penilai + 1 sesi penilaian sudah final (tersimpan='y') dan
 * langsung diagregasi, supaya modul Hasil Penilaian Soft Comp bisa langsung diuji
 * tanpa mengisi alur penilai manual dulu. Pola sama seperti PenilaianSkiDummySeeder
 * di Fase 2 Irisan 4a/4b.
 *
 * Dijalankan SETELAH SoftCompMasterSeeder (butuh soal+standar) dan SpiRealDataSeeder
 * (butuh user pegawai nyata).
 */
class PenilaianSoftCompDummySeeder extends Seeder
{
    public function run(): void
    {
        $dinilai = User::whereNotNull('jabatan_id')->orderBy('nik')->skip(1)->first();
        $penilai = User::whereNotNull('jabatan_id')->orderBy('nik')->skip(2)->first();

        if (! $dinilai || ! $penilai) {
            $this->command?->warn('Belum cukup user dengan jabatan_id, jalankan SpiRealDataSeeder dulu. Dummy penilaian soft comp dilewati.');

            return;
        }

        $periode = now()->year;

        PenilaiSoftComp::updateOrCreate(
            ['nik' => $dinilai->nik, 'periode' => $periode],
            ['penilai_1' => $penilai->nik]
        );

        $sesi = PenilaianSoftComp::updateOrCreate(
            ['nikpenilai' => $penilai->nik, 'nik' => $dinilai->nik, 'periode' => $periode],
            ['tgl' => now(), 'status' => 'selesai', 'tersimpan' => 'y']
        );

        $standarList = StandarSoftComp::berlaku()->where('jabatan_id', $dinilai->jabatan_id)->get();

        foreach ($standarList as $standar) {
            $jawaban = JawabanSoftComp::where('soal_soft_comp_id', $standar->soal_soft_comp_id)
                ->where('bobot', 3)
                ->first();

            if (! $jawaban) {
                continue;
            }

            PenilaianDetailSoftComp::updateOrCreate(
                ['penilaian_soft_comp_id' => $sesi->idpenilaian, 'soal_soft_comp_id' => $standar->soal_soft_comp_id],
                ['jawaban_soft_comp_id' => $jawaban->id, 'bobot' => $jawaban->bobot]
            );
        }

        (new SoftKkjScoreCalculator(new OutlierCalculator))->agregasi($dinilai->nik, $periode);
    }
}
