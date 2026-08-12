<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Rantai penilaian CAPAIAN (bukan target) -- karyawan klaim skor -> atasan langsung
    // (B) menilai/acc -> atasan dari B (C) approve -> admin approve. Kolom TERPISAH dari
    // status_approval milik kpi_individu (itu approval TARGET, alur beda & tetap jalan
    // apa adanya) supaya tidak mengubah makna kolom yang sudah dipakai di banyak tempat.
    public function up(): void
    {
        Schema::table('kpi_capaian_kuartal', function (Blueprint $table) {
            $table->unsignedTinyInteger('klaim_skor')->nullable()->after('persentase_capaian')
                ->comment('1-4, skor yang diklaim karyawan sendiri saat submit');
            $table->text('catatan_karyawan')->nullable()->after('klaim_skor');
            $table->enum('status_penilaian', [
                'belum_dinilai', 'menunggu_atasan_1', 'dikembalikan', 'menunggu_atasan_2', 'menunggu_admin', 'disetujui',
            ])->default('belum_dinilai')->after('catatan_karyawan');
            $table->unsignedTinyInteger('skor_final')->nullable()->after('status_penilaian')
                ->comment('1-4, ditetapkan atasan langsung (B) saat acc -- ini yang resmi dipakai');
            $table->string('dinilai_oleh', 20)->nullable()->after('skor_final')->comment('nik atasan langsung (B)');
            $table->string('disetujui_oleh', 20)->nullable()->after('dinilai_oleh')->comment('nik atasan dari atasan (C)');
            $table->text('catatan_pengembalian')->nullable()->after('disetujui_oleh');
            $table->string('dikembalikan_oleh', 20)->nullable()->after('catatan_pengembalian');
            $table->index('status_penilaian');
        });
    }

    public function down(): void
    {
        Schema::table('kpi_capaian_kuartal', function (Blueprint $table) {
            $table->dropIndex(['status_penilaian']);
            $table->dropColumn([
                'klaim_skor', 'catatan_karyawan', 'status_penilaian', 'skor_final',
                'dinilai_oleh', 'disetujui_oleh', 'catatan_pengembalian', 'dikembalikan_oleh',
            ]);
        });
    }
};
