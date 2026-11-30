<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Kolom formulir KPI Excel yang belum punya tempat. Nullable: KPI lama tidak punya datanya.
    public function up(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->text('kriteria_penilaian')->nullable()->after('formula_penilaian');
            $table->string('satuan', 50)->nullable()->after('target');
            $table->string('data_konsolidasi', 100)->nullable()->after('frekuensi');
            $table->string('data_producer')->nullable()->after('data_konsolidasi');
        });
    }

    public function down(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->dropColumn(['kriteria_penilaian', 'satuan', 'data_konsolidasi', 'data_producer']);
        });
    }
};
