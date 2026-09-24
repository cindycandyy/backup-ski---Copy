<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boundary_indicator_karyawan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('boundary_indicator_id')->constrained('boundary_indicator')->cascadeOnDelete();
            $table->string('karyawan_id', 20)->comment('nik');
            $table->year('periode');
            $table->enum('status', ['Terpenuhi', 'Tidak Terpenuhi', 'Belum Dinilai'])->default('Belum Dinilai');
            $table->text('catatan')->nullable();
            $table->string('updated_by', 20)->nullable();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['boundary_indicator_id', 'karyawan_id', 'periode'], 'uq_bik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boundary_indicator_karyawan');
    }
};
