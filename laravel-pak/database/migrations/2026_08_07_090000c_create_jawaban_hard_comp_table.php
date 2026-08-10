<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pilihan jawaban Hard Competency -- port tabel `jawaban_hard` di sistem lama.
 *
 * Beda dengan Soft Competency: jumlah pilihan TIDAK dipatok 4, dan pilihan yang benar
 * ditandai lewat `nilai` (poin kalau dipilih). Bawaan sistem lama: 5 poin per jawaban
 * benar, 20 soal x 5 = 100 (skor maksimal).
 *
 * PERBAIKAN dari sistem lama: tabel `jawaban_hard` lama punya DUA kolom nilai --
 * `bobot` dan `nilai`. UI admin (soal_kuis_hard.php) hanya menulis `bobot`, sedangkan
 * penilai ujian (kerja_hard.php:39) membaca `nilai`. Akibatnya setiap soal yang dibuat
 * lewat UI selalu bernilai 0. Di sini cukup SATU kolom `nilai`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jawaban_hard_comp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soal_hard_comp_id')->constrained('soal_hard_comp')->cascadeOnDelete();
            $table->text('jawaban');
            $table->unsignedTinyInteger('nilai')->default(0)->comment('poin yang didapat kalau pilihan ini dipilih; 0 = salah');
            $table->unsignedTinyInteger('nourut');
            $table->timestamps();

            $table->unique(['soal_hard_comp_id', 'nourut'], 'uq_jawaban_hard_comp_nourut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jawaban_hard_comp');
    }
};
