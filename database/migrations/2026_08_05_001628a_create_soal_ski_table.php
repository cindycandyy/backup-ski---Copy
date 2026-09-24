<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Konsolidasi dari soal_ski2 (skema lama, "menang" atas soal_ski legacy -- lihat lampiran
    // "Asumsi Skema Database Produksi" di TODO-CODING-LARAVEL.md).
    // 1 baris = 1 soal/target milik 1 pegawai pada 1 periode.
    public function up(): void
    {
        Schema::create('soal_ski', function (Blueprint $table) {
            $table->id();
            $table->year('periode');
            $table->text('soal');
            $table->foreignId('tipe_ski_id')->constrained('tipe_ski');
            $table->unsignedInteger('iddep')->nullable()->comment('FK logis ke departemen2.iddep di sistem lama, tabel departemen belum dimigrasi (ditunda ke Fase 5)');
            $table->string('nik', 20)->nullable()->comment('nik pegawai pemilik soal ini, kosong jika soal umum');
            $table->string('jabatan')->nullable();
            $table->timestamps();

            $table->index(['periode', 'iddep']);
            $table->index('nik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soal_ski');
    }
};
