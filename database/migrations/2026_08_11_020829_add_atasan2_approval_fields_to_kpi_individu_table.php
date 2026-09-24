<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tambah tier kedua atasan (C, atasan dari atasan langsung) ke alur approval target KPI --
    // sebelumnya cuma 1 tingkat atasan (B) -> admin. Pola kolom sama dgn skor_final/dinilai_oleh/
    // disetujui_oleh di kpi_capaian_kuartal: skor B dan skor C dicatat terpisah.
    public function up(): void
    {
        // Enum tidak bisa diubah lewat Schema::table biasa di MySQL -- perlu raw statement.
        DB::statement("ALTER TABLE kpi_individu MODIFY status_approval ENUM('draft', 'menunggu_atasan', 'menunggu_atasan_2', 'menunggu_admin', 'aktif', 'ditolak') DEFAULT 'aktif'");

        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->unsignedTinyInteger('skor_atasan_2')->nullable()->after('skor_atasan')
                ->comment('1-4, penilaian kelayakan target oleh atasan dari atasan (C) saat approve');
            $table->string('disetujui_atasan_2_oleh', 20)->nullable()->after('skor_atasan_2')
                ->comment('nik atasan C yang approve, audit trail');
        });
    }

    public function down(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->dropColumn(['skor_atasan_2', 'disetujui_atasan_2_oleh']);
        });

        DB::statement("ALTER TABLE kpi_individu MODIFY status_approval ENUM('draft', 'menunggu_atasan', 'menunggu_admin', 'aktif', 'ditolak') DEFAULT 'aktif'");
    }
};
