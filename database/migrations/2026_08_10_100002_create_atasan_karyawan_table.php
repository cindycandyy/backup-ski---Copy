<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Assignment atasan->karyawan per periode, admin-curated. Pola sama persis dengan
    // menilai_ski (assignment penilai KPI SoftComp) -- bukan diturunkan dari
    // Jabatan.urutan/struktur organisasi, supaya fleksibel & tidak berasumsi hierarki linear.
    public function up(): void
    {
        Schema::create('atasan_karyawan', function (Blueprint $table) {
            $table->id();
            $table->string('atasan_nik', 20);
            $table->string('karyawan_nik', 20);
            $table->year('periode');
            $table->timestamps();

            $table->unique(['karyawan_nik', 'periode'], 'uq_atasan_karyawan_karyawan_periode');
            $table->index('atasan_nik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atasan_karyawan');
    }
};
