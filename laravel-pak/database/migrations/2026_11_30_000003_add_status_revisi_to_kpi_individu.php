<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // 'revisi' = dikembalikan atasan 1 untuk diperbaiki, dibedakan dari 'ditolak'.
    public function up(): void
    {
        DB::statement("ALTER TABLE kpi_individu MODIFY status_approval ENUM('draft','menunggu_atasan','menunggu_atasan_2','menunggu_admin','aktif','ditolak','revisi') NULL DEFAULT 'aktif'");
    }

    public function down(): void
    {
        DB::table('kpi_individu')->where('status_approval', 'revisi')->update(['status_approval' => 'ditolak']);
        DB::statement("ALTER TABLE kpi_individu MODIFY status_approval ENUM('draft','menunggu_atasan','menunggu_atasan_2','menunggu_admin','aktif','ditolak') NULL DEFAULT 'aktif'");
    }
};
