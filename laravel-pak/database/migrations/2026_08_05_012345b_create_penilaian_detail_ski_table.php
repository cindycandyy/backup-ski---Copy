<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Port dari penilaiandetail_ski (skema lama), TAPI dengan perubahan desain sengaja:
    // upsert per soal (UNIQUE penilaian_ski_id+soal_ski_id) menggantikan pola delete-all+reinsert
    // yang rapuh di kode lama (bergantung trik DOM tab tersembunyi -- lihat catatan riset Irisan 4a).
    public function up(): void
    {
        Schema::create('penilaian_detail_ski', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penilaian_ski_id')->constrained('penilaian_ski', 'idpenilaian')->cascadeOnDelete();
            $table->foreignId('soal_ski_id')->constrained('soal_ski');
            $table->foreignId('jawaban_ski_id')->constrained('jawaban_ski');
            $table->unsignedTinyInteger('bobot')->comment('snapshot jawaban_ski.bobot saat submit, bukan live-join');
            $table->timestamps();

            $table->unique(['penilaian_ski_id', 'soal_ski_id'], 'uq_penilaian_detail_sesi_soal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian_detail_ski');
    }
};
