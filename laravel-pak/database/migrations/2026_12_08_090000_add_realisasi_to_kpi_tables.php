<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->string('satuan_realisasi', 30)->nullable()->after('satuan');
        });

        Schema::table('kpi_capaian_kuartal', function (Blueprint $table) {
            $table->decimal('target_angka', 20, 2)->nullable()->after('persentase_capaian');
            $table->decimal('realisasi', 20, 2)->nullable()->after('target_angka');
        });
    }

    public function down(): void
    {
        Schema::table('kpi_capaian_kuartal', function (Blueprint $table) {
            $table->dropColumn(['target_angka', 'realisasi']);
        });

        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->dropColumn('satuan_realisasi');
        });
    }
};
