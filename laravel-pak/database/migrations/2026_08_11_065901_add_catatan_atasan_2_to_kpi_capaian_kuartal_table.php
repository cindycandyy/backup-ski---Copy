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
        Schema::table('kpi_capaian_kuartal', function (Blueprint $table) {
            $table->text('catatan_atasan_2')->nullable()->after('disetujui_oleh')
                ->comment('catatan wajib atasan C saat approve capaian');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kpi_capaian_kuartal', function (Blueprint $table) {
            $table->dropColumn('catatan_atasan_2');
        });
    }
};
