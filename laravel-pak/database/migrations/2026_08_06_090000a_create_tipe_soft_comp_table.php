<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori soal Soft Competency (KKJ) -- port tabel `tipe` di sistem lama.
 * Isinya secara semantik 3 baris tetap: Kompetensi Inti / Peran / Pendukung
 * (idtipe 1/2/3 di sistem lama, dikonfirmasi dari raportAdmin.php & standard_kkj_add.php).
 * Tetap dibuat sebagai tabel (bukan enum) supaya SDM bisa menambah kategori sendiri,
 * sama seperti sistem lama yang menyediakan tombol Tambah kategori.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipe_soft_comp', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->unsignedTinyInteger('urutan')->default(1)->comment('urutan tampil tab/kategori');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipe_soft_comp');
    }
};
