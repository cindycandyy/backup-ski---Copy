<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Catatan wajib Atasan 2 saat approve per-orang (beda dari catatan_penolakan yg
    // sudah ada -- itu cuma terisi saat tolak, ini WAJIB terisi juga saat approve).
    public function up(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->text('catatan_atasan_2')->nullable()->after('disetujui_atasan_2_oleh')
                ->comment('catatan wajib atasan C saat approve per-orang');
        });
    }

    public function down(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->dropColumn('catatan_atasan_2');
        });
    }
};
