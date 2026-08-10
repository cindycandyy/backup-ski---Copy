<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Kolom approval TERPISAH dari `status` (aktif/nonaktif) yang sudah ada -- `status` itu
    // flag siklus-hidup record, dibaca KpiIndividu::scopeAktif() untuk hitung skor. Kalau
    // approval digabung ke situ akan mengubah makna kolom yang sudah dipakai di banyak tempat.
    public function up(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            // default 'aktif' supaya baris lama/data dummy existing otomatis backfill benar.
            $table->enum('status_approval', ['draft', 'menunggu_atasan', 'menunggu_admin', 'aktif', 'ditolak'])
                ->default('aktif')->after('status');
            $table->unsignedTinyInteger('skor_atasan')->nullable()->after('status_approval')
                ->comment('1-4, penilaian kelayakan target oleh atasan saat approve/reject');
            $table->text('catatan_penolakan')->nullable()->after('skor_atasan');
            $table->string('ditolak_oleh', 20)->nullable()->after('catatan_penolakan')->comment('nik penolak');
            $table->index('status_approval');
        });
    }

    public function down(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->dropIndex(['status_approval']);
            $table->dropColumn(['status_approval', 'skor_atasan', 'catatan_penolakan', 'ditolak_oleh']);
        });
    }
};
