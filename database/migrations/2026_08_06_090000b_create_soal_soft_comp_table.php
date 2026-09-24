<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soal Soft Competency (KKJ) -- port tabel `soal` di sistem lama.
 * Dua kolom teks yang mudah tertukar (ikut penamaan sistem lama):
 *  - `kompetensi` : nama singkat kompetensinya, mis. "Stakeholder Satisfaction (SS)".
 *                   Ini yang ditampilkan di tabel Standar KKJ.
 *  - `deskripsi`  : teks pertanyaan panjang yang dibaca penilai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soal_soft_comp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipe_soft_comp_id')->constrained('tipe_soft_comp');
            $table->string('kompetensi')->comment('nama singkat kompetensi, tampil di tabel Standar KKJ');
            $table->text('deskripsi')->comment('teks pertanyaan lengkap yang dibaca penilai');
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();

            $table->index('tipe_soft_comp_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soal_soft_comp');
    }
};
