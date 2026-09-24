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
        // Kriteria skor 4/3/2/1 -- port kolom M/N/O/P form Excel KPI (lihat
        // ImportKpiIndividuExcel::rangkaiFormula/rangkaiFormulaFlat). Teks bebas
        // (mis. "≥100%", "80-89%", "16 hari"), BUKAN angka murni -- rentangnya beda-beda
        // per KPI tergantung target & polaritas, jadi tidak bisa dihitung otomatis.
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->string('kriteria_skor_4')->nullable()->after('formula_penilaian');
            $table->string('kriteria_skor_3')->nullable()->after('kriteria_skor_4');
            $table->string('kriteria_skor_2')->nullable()->after('kriteria_skor_3');
            $table->string('kriteria_skor_1')->nullable()->after('kriteria_skor_2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->dropColumn(['kriteria_skor_4', 'kriteria_skor_3', 'kriteria_skor_2', 'kriteria_skor_1']);
        });
    }
};
