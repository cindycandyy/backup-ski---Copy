<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Standar KKJ: nilai standar (1-5) yang diharapkan untuk tiap kombinasi soal x jabatan.
 * Port tabel `standarpeg2` sistem lama.
 *
 * Penyederhanaan disengaja: sistem lama menyimpan idjabatan + iddep + SALINAN TEKS nama
 * jabatan (denormalisasi). Di sini cukup `jabatan_id` -- departemennya sudah bisa dibaca
 * lewat relasi Jabatan->departemen, dan nama jabatan tidak perlu diduplikasi.
 *
 * Seperti sistem lama, tabel ini TIDAK punya kolom periode: standar berlaku global,
 * bukan per tahun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standar_soft_comp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soal_soft_comp_id')->constrained('soal_soft_comp')->cascadeOnDelete();
            $table->foreignId('jabatan_id')->constrained('jabatan')->cascadeOnDelete();
            $table->unsignedTinyInteger('std')->default(0)->comment('nilai standar 1-5; 0 = tidak berlaku utk jabatan ini');
            $table->timestamps();

            $table->unique(['soal_soft_comp_id', 'jabatan_id'], 'uq_standar_soft_comp');
            $table->index('jabatan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standar_soft_comp');
    }
};
