<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori (set) soal Hard Competency -- port tabel `tipe_hard` di sistem lama.
 * Isi bawaan 2 set, sesuai petunjuk pengerjaan di hardc.php:
 *  - "Sistem Manajemen dan Health Safety Environment"
 *  - "Product Knowledge"
 * Tetap tabel (bukan enum) supaya SDM bisa menambah set soal sendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipe_hard_comp', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->unsignedTinyInteger('urutan')->default(1)->comment('urutan tampil tab/kategori');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipe_hard_comp');
    }
};
