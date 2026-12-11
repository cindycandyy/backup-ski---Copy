<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('justifikasi_dibuka', function (Blueprint $table) {
            $table->id();
            $table->string('nik_svp', 20);
            $table->unsignedSmallInteger('periode');
            $table->string('dibuka_oleh', 20);
            $table->timestamps();

            $table->unique(['nik_svp', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('justifikasi_dibuka');
    }
};
