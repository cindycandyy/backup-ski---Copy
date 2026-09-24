<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Port dari penilaiandetail2 (skema lama), TAPI ternormalisasi -- menggantikan
    // upsert per soal (UNIQUE penilaian_soft_comp_id+soal_soft_comp_id) menggantikan
    // pola delete-all+reinsert di kode lama. Pola sama persis dgn penilaian_detail_ski.
    public function up(): void
    {
        Schema::create('penilaian_detail_soft_comp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penilaian_soft_comp_id')->constrained('penilaian_soft_comp', 'idpenilaian')->cascadeOnDelete();
            $table->foreignId('soal_soft_comp_id')->constrained('soal_soft_comp');
            $table->foreignId('jawaban_soft_comp_id')->constrained('jawaban_soft_comp');
            $table->unsignedTinyInteger('bobot')->comment('snapshot jawaban_soft_comp.bobot saat submit, bukan live-join');
            $table->timestamps();

            $table->unique(['penilaian_soft_comp_id', 'soal_soft_comp_id'], 'uq_penilaian_detail_sc_sesi_soal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian_detail_soft_comp');
    }
};
