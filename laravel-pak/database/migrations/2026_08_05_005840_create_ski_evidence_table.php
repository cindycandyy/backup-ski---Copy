<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Konsolidasi dari jawab_ski_pegawai (Target Kinerja, per-nik, banyak file)
    // dan jawab_ski_kewajiban (Target Wajib, shared per soal+periode, TANPA nik) dari
    // skema lama menjadi satu tabel. Perbedaan perilaku dipertahankan lewat kolom nik
    // yang nullable -- lihat komentar di bawah.
    public function up(): void
    {
        Schema::create('ski_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soal_ski_id')->constrained('soal_ski')->cascadeOnDelete();
            $table->string('nik', 20)->nullable()
                ->comment('diisi utk Target Kinerja (evidence per-orang); NULL utk Target Wajib (shared per soal+periode, port dari jawab_ski_kewajiban lama yg tidak punya kolom nik)');
            $table->year('periode');
            $table->string('nama_file')->nullable()->comment('nama evidence yg diinput user, port dari jawab_ski_pegawai.nama_file');
            $table->string('file_path')->comment('nama file fisik di storage (disk public)');
            $table->string('uploaded_by', 20)->comment('nik yang melakukan upload, untuk audit trail');
            $table->timestamps();

            $table->index(['soal_ski_id', 'nik', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ski_evidence');
    }
};
