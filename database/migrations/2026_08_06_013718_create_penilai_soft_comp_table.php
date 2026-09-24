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
        Schema::create('penilai_soft_comp', function (Blueprint $table) {
            $table->id();
            $table->string('nik'); // NIK pegawai yang dinilai
            $table->unsignedSmallInteger('periode');
            $table->string('penilai_1')->nullable();
            $table->string('penilai_2')->nullable();
            $table->string('penilai_3')->nullable();
            $table->string('penilai_4')->nullable();
            $table->string('penilai_5')->nullable();
            $table->string('penilai_6')->nullable();
            $table->string('penilai_7')->nullable();
            $table->string('penilai_8')->nullable();
            $table->timestamps();

            $table->unique(['nik', 'periode']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penilai_soft_comp');
    }
};
