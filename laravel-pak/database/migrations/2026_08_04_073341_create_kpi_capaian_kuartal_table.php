<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_capaian_kuartal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_individu_id')->constrained('kpi_individu')->cascadeOnDelete();
            $table->enum('kuartal', ['Q1', 'Q2', 'Q3', 'Q4']);
            $table->year('tahun');
            $table->decimal('persentase_capaian', 5, 2)->nullable()->comment('0.00 - 100.00, NULL = belum diisi');
            $table->string('dokumen_pendukung')->nullable()->comment('nama file di storage fileKpiIndividu/, opsional');
            $table->dateTime('tanggal_upload')->nullable();
            $table->string('diupload_oleh', 20)->nullable()->comment('nik pengupload, untuk audit trail');
            $table->timestamps();

            $table->unique(['kpi_individu_id', 'kuartal', 'tahun'], 'uq_kpi_kuartal_tahun');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_capaian_kuartal');
    }
};
