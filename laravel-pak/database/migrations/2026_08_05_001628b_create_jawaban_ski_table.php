<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Konsolidasi dari jawaban_ski2. Opsi jawaban skala 1-4 per soal (bobot 1-4), nourut = 5-bobot
    // (pola dari jawab_ski_user.php act=add_ok: $urut = 5 - $bobot).
    public function up(): void
    {
        Schema::create('jawaban_ski', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soal_ski_id')->constrained('soal_ski')->cascadeOnDelete();
            $table->text('jawaban');
            $table->unsignedTinyInteger('bobot')->comment('skala 1-4');
            $table->unsignedTinyInteger('nourut');
            $table->timestamps();

            $table->unique(['soal_ski_id', 'bobot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jawaban_ski');
    }
};
