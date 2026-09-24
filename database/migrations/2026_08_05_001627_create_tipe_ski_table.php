<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Konsolidasi dari tipe_ski (skema lama) -- kategori soal: "Target Kinerja" (idtipe=1), "Target Wajib" (idtipe=2).
    public function up(): void
    {
        Schema::create('tipe_ski', function (Blueprint $table) {
            $table->id();
            $table->string('tipe');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipe_ski');
    }
};
