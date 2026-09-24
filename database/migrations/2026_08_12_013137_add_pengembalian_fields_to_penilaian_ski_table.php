<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('penilaian_ski', function (Blueprint $table) {
            $table->text('catatan_pengembalian')->nullable()->after('tgl_verifikasi');
            $table->string('dikembalikan_oleh', 20)->nullable()->after('catatan_pengembalian');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penilaian_ski', function (Blueprint $table) {
            $table->dropColumn(['catatan_pengembalian', 'dikembalikan_oleh']);
        });
    }
};
