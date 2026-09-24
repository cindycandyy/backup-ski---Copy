<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jawaban yang dipilih pegawai per soal dalam satu sesi ujian.
 * Port tabel `penilaiandetail_hard` sistem lama.
 *
 * `nilai` adalah snapshot dari jawaban_hard_comp.nilai saat menjawab (pola sama dengan
 * penilaian_detail_ski.bobot): kalau kunci jawaban diubah setelah ujian, nilai yang
 * sudah terlanjur didapat tidak ikut berubah.
 *
 * UNIQUE (sesi, soal) menggantikan pola delete-all+reinsert sistem lama
 * (kerja_hard.php:32-42) yang menghapus seluruh jawaban tiap kali autosave.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jawaban_sesi_hard', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_ujian_hard_id')->constrained('sesi_ujian_hard')->cascadeOnDelete();
            $table->foreignId('soal_hard_comp_id')->constrained('soal_hard_comp');
            $table->foreignId('jawaban_hard_comp_id')->constrained('jawaban_hard_comp');
            $table->unsignedTinyInteger('nilai')->comment('snapshot jawaban_hard_comp.nilai saat menjawab');
            $table->timestamps();

            $table->unique(['sesi_ujian_hard_id', 'soal_hard_comp_id'], 'uq_jawaban_sesi_hard_soal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jawaban_sesi_hard');
    }
};
