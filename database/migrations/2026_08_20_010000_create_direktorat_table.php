<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('direktorat', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::table('departemen', function (Blueprint $table) {
            $table->foreignId('direktorat_id')->nullable()->after('nama')->constrained('direktorat')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('departemen', function (Blueprint $table) {
            $table->dropConstrainedForeignId('direktorat_id');
        });

        Schema::dropIfExists('direktorat');
    }
};
