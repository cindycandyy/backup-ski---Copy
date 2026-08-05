<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Port dari jawab_ski_pegawai2.penjelasan (skema lama) -- konsolidasi: penjelasan
    // ketercapaian levelnya 1-per-assignment (1 pegawai, 1 soal, 1 periode), jadi
    // ditaruh sebagai kolom di standarpeg_ski, bukan tabel evidence per-file terpisah.
    public function up(): void
    {
        Schema::table('standarpeg_ski', function (Blueprint $table) {
            $table->text('penjelasan')->nullable()->after('app');
        });
    }

    public function down(): void
    {
        Schema::table('standarpeg_ski', function (Blueprint $table) {
            $table->dropColumn('penjelasan');
        });
    }
};
