<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('justifikasi_dibuka', function (Blueprint $table) {
            $table->timestamp('selesai_at')->nullable()->after('dibuka_oleh');
            $table->string('selesai_oleh', 20)->nullable()->after('selesai_at');
        });
    }

    public function down(): void
    {
        Schema::table('justifikasi_dibuka', function (Blueprint $table) {
            $table->dropColumn(['selesai_at', 'selesai_oleh']);
        });
    }
};
