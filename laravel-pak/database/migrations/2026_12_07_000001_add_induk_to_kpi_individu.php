<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Judul KPI induk untuk sub-KPI a/b/c (baris judulnya sendiri tidak diimpor sebagai KPI). */
    public function up(): void
    {
        Schema::table('kpi_individu', fn (Blueprint $t) => $t->string('induk')->nullable()->after('nama'));
    }

    public function down(): void
    {
        Schema::table('kpi_individu', fn (Blueprint $t) => $t->dropColumn('induk'));
    }
};
