<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Opsi jawaban skala 1-4 per soal Soft Competency -- port tabel `jawaban` sistem lama.
 * Pola sengaja dibuat sama persis dengan `jawaban_ski` supaya bisa memakai ulang alur
 * "generate/replace 4 opsi sekaligus" (lihat MasterSoalSkiController::simpanJawabanSkala).
 *
 * Kolom `iddep` dan `huruf` dari sistem lama TIDAK diikutkan: opsi jawaban di sana bisa
 * berbeda per departemen, tapi seluruh alur skoring hanya memakai `bobot` -- kerumitan
 * per-departemen itu tidak dipakai. Bisa ditambahkan lagi kalau memang dibutuhkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jawaban_soft_comp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soal_soft_comp_id')->constrained('soal_soft_comp')->cascadeOnDelete();
            $table->text('jawaban');
            $table->unsignedTinyInteger('bobot')->comment('skala 1-4, dipakai sebagai nilai mentah saat skoring');
            $table->unsignedTinyInteger('nourut');
            $table->timestamps();

            $table->unique(['soal_soft_comp_id', 'bobot'], 'uq_jawaban_soft_comp_bobot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jawaban_soft_comp');
    }
};
