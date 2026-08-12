<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kpi_capaian_kuartal', function (Blueprint $table) {
            $table->unsignedTinyInteger('bulan')->nullable()->after('kuartal')->comment('1-12, hanya diisi untuk KPI frekuensi=Monthly, NULL untuk kuartal/tahunan/semesteran');

            // Index lama dipakai jadi index pendukung FK kpi_individu_id -- tambah yang baru
            // dulu sebelum drop yang lama, MySQL butuh minimal 1 index yg cover kolom FK terus-menerus.
            $table->unique(['kpi_individu_id', 'kuartal', 'tahun', 'bulan'], 'uq_kpi_kuartal_tahun_bulan');
            $table->dropUnique('uq_kpi_kuartal_tahun');
        });
    }

    public function down(): void
    {
        Schema::table('kpi_capaian_kuartal', function (Blueprint $table) {
            $table->unique(['kpi_individu_id', 'kuartal', 'tahun'], 'uq_kpi_kuartal_tahun');
            $table->dropUnique('uq_kpi_kuartal_tahun_bulan');
            $table->dropColumn('bulan');
        });
    }
};
