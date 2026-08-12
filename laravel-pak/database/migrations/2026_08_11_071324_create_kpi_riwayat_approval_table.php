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
        Schema::create('kpi_riwayat_approval', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_individu_id')->nullable()->constrained('kpi_individu')->cascadeOnDelete();
            $table->foreignId('kpi_capaian_kuartal_id')->nullable()->constrained('kpi_capaian_kuartal')->cascadeOnDelete();
            $table->enum('fase', ['target_kpi', 'capaian']);
            $table->enum('aksi', ['approve', 'reject', 'kembalikan']);
            $table->enum('tingkat', ['atasan_1', 'atasan_2', 'admin']);
            $table->string('oleh', 20);
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_riwayat_approval');
    }
};
