<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // SISTEM tetap ada di enum supaya data lama tidak rusak -- cuma tidak bisa dipilih lagi.
    public function up(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->enum('tipe_validitas', ['ACTIVITY', 'DOKUMEN', 'SISTEM', 'KEDUANYA'])->default('DOKUMEN')->change();
        });
    }

    public function down(): void
    {
        Schema::table('kpi_individu', function (Blueprint $table) {
            $table->enum('tipe_validitas', ['ACTIVITY', 'DOKUMEN', 'SISTEM'])->default('DOKUMEN')->change();
        });
    }
};
