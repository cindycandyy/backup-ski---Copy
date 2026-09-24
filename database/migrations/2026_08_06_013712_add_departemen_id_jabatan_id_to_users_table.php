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
        Schema::table('users', function (Blueprint $table) {
            // Nullable & tidak drop kolom jabatan/departemen (string) lama -- backward-compatible
            // selama data lama belum sepenuhnya dimigrasikan ke relasi baru.
            $table->foreignId('departemen_id')->nullable()->after('iddep')->constrained('departemen')->nullOnDelete();
            $table->foreignId('jabatan_id')->nullable()->after('departemen_id')->constrained('jabatan')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['departemen_id']);
            $table->dropForeign(['jabatan_id']);
            $table->dropColumn(['departemen_id', 'jabatan_id']);
        });
    }
};
