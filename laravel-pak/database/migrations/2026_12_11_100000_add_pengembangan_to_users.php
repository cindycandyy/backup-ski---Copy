<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Peserta Program Pengembangan: bekerja/KPI di unit lain, tapi jabatan & departemen asal
            // tetap (dipakai Soft Comp). Jabatan di kolom users.jabatan diberi akhiran "(Pengembangan)".
            $table->boolean('pengembangan')->default(false)->after('aktif');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('pengembangan');
        });
    }
};
