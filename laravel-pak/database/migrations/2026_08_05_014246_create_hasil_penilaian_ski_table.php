<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hasil_penilaian_ski', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 20)->comment('nik pegawai yang dinilai');
            $table->year('periode');
            $table->enum('quarter', ['Q1', 'Q2', 'Q3', 'Q4']);
            $table->foreignId('soal_ski_id')->constrained('soal_ski');
            $table->string('nikpenilai', 20)->comment('snapshot siapa penilainya saat agregat dibuat');
            $table->unsignedTinyInteger('bobot')->comment('snapshot nilai jawaban final, setelah koreksi SDM jika ada');
            $table->timestamps();
            $table->unique(['nik', 'periode', 'quarter', 'soal_ski_id'], 'uq_hasil_penilaian_ski_soal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hasil_penilaian_ski');
    }
};
