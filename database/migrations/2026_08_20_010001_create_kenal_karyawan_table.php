<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kenal_karyawan', function (Blueprint $table) {
            $table->id();
            $table->string('nik_a');
            $table->string('nik_b');
            $table->timestamps();
            $table->unique(['nik_a', 'nik_b']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kenal_karyawan');
    }
};
