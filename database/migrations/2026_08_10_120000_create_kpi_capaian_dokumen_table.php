<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Evidence multi-file (2-10 per submit) per capaian kuartal. Kolom lama
    // kpi_capaian_kuartal.dokumen_pendukung DIBIARKAN (data lama tetap kebaca via
    // fallback di kode), upload BARU pakai tabel ini -- 1 baris per file.
    public function up(): void
    {
        Schema::create('kpi_capaian_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_capaian_kuartal_id')->constrained('kpi_capaian_kuartal')->cascadeOnDelete();
            $table->string('nama_file');
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_capaian_dokumen');
    }
};
