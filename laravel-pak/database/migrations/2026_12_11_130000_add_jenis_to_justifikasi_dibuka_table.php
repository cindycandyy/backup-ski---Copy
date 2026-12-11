<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('justifikasi_dibuka', function (Blueprint $table) {
            $table->string('jenis', 20)->default('staf')->after('id');
            $table->dropUnique(['nik_svp', 'periode']);
            $table->unique(['jenis', 'nik_svp', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::table('justifikasi_dibuka', function (Blueprint $table) {
            $table->dropUnique(['jenis', 'nik_svp', 'periode']);
            $table->dropColumn('jenis');
            $table->unique(['nik_svp', 'periode']);
        });
    }
};
