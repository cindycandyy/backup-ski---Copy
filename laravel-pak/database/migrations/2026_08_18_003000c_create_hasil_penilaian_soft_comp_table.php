<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Port dari proses_penilaian2 (skema lama), disederhanakan. Beda dari
    // hasil_penilaian_ski: di sini tersimpan hasil AGREGAT per soal langsung
    // (rerata_soal, kkj_soal) -- bukan baris mentah per penilai -- karena Soft Comp
    // memang dinilai banyak penilai per soal by design (tidak ada "1 penilai final"
    // seperti SKI), jadi baris per-penilai cukup di penilaian_detail_soft_comp.
    // Dihapus+insert ulang tiap kali SoftKkjScoreCalculator::agregasi() dijalankan.
    public function up(): void
    {
        Schema::create('hasil_penilaian_soft_comp', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 20)->comment('nik pegawai yang dinilai');
            $table->year('periode');
            $table->foreignId('soal_soft_comp_id')->constrained('soal_soft_comp');
            $table->decimal('rerata_soal', 4, 2)->comment('rata-rata tanpa outlier dari semua penilai utk soal ini');
            $table->decimal('kkj_soal', 4, 2)->comment('min(4, rerata_soal/std*4)');
            $table->unsignedTinyInteger('std')->comment('snapshot std jabatan saat agregasi');
            $table->timestamps();

            $table->unique(['nik', 'periode', 'soal_soft_comp_id'], 'uq_hasil_penilaian_sc_soal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_penilaian_soft_comp');
    }
};
