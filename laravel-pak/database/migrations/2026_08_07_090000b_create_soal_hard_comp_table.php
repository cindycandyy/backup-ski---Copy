<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soal pilihan ganda Hard Competency -- port tabel `soal_hard` di sistem lama.
 *
 * Beda dengan Soft Competency: soal Hard adalah kuis benar/salah, jadi hanya ada
 * satu kolom teks pertanyaan (`soal`), bukan pasangan kompetensi+deskripsi.
 *
 * `no_soal` = nomor urut tampil di dalam satu tipe, BUKAN jumlah soal
 * (dikonfirmasi dari placeholder "isi no urutan soal" di soal_kuis_hard.php:38).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soal_hard_comp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipe_hard_comp_id')->constrained('tipe_hard_comp');
            $table->unsignedSmallInteger('no_soal')->comment('nomor urut tampil dalam satu tipe');
            $table->text('soal');
            $table->boolean('aktif')->default(true)->comment('soal nonaktif tidak ikut diujikan, tapi riwayat nilainya tetap utuh');
            $table->timestamps();

            $table->index('tipe_hard_comp_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soal_hard_comp');
    }
};
