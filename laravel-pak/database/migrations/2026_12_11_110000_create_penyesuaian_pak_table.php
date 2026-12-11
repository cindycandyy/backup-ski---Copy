<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyesuaian_pak', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 20);
            $table->unsignedSmallInteger('periode');
            $table->decimal('nilai', 4, 2);
            $table->text('alasan')->nullable();
            $table->string('diubah_oleh', 20);
            $table->timestamps();

            $table->unique(['nik', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyesuaian_pak');
    }
};
