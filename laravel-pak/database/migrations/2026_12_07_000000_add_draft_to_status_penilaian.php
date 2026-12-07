<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LAMA = ['belum_dinilai', 'menunggu_atasan_1', 'dikembalikan', 'menunggu_atasan_2', 'menunggu_admin', 'disetujui'];

    public function up(): void
    {
        Schema::table('kpi_capaian_kuartal', function (Blueprint $table) {
            $table->enum('status_penilaian', [...self::LAMA, 'draft'])->default('belum_dinilai')->change();
        });
    }

    public function down(): void
    {
        DB::table('kpi_capaian_kuartal')->where('status_penilaian', 'draft')->update(['status_penilaian' => 'dikembalikan']);
        Schema::table('kpi_capaian_kuartal', function (Blueprint $table) {
            $table->enum('status_penilaian', self::LAMA)->default('belum_dinilai')->change();
        });
    }
};
