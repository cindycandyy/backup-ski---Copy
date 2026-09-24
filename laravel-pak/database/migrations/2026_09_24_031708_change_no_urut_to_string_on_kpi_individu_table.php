<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * no_urut diubah dari integer jadi string -- nomor KPI dari Excel HR bisa berupa
     * "6a"/"1B" (sub-item), bukan cuma angka murni. Dulu dipaksa (int), kolom huruf
     * ke-generate jadi nomor baru sendiri & bikin total hitungan KPI salah.
     */
    public function up(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->string('no_urut', 10)->default('0')->change();
        });
    }

    public function down(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->unsignedInteger('no_urut')->default(0)->change();
        });
    }
};
