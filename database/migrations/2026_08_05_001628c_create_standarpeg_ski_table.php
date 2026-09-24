<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Konsolidasi dari standarpeg_ski2. Mapping "standar" pegawai <-> soal SKI pada 1 periode.
    // id lama = concat string "idsoal-iddep-nik" (lihat standard_ski.php); di sini diganti unique constraint
    // gabungan yang setara secara fungsional, id tetap auto-increment standar Eloquent.
    public function up(): void
    {
        Schema::create('standarpeg_ski', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soal_ski_id')->constrained('soal_ski');
            $table->string('nik', 20);
            $table->string('nama_jabatan')->nullable();
            $table->year('periode');
            $table->unsignedInteger('iddep')->nullable();
            $table->enum('app', ['y', 'n'])->default('n')->comment('status approval atasan');
            $table->timestamps();

            $table->unique(['soal_ski_id', 'iddep', 'nik'], 'uq_standarpeg_ski');
            $table->index(['nik', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standarpeg_ski');
    }
};
