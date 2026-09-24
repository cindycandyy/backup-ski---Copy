<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Laravel tidak punya helper ubah enum tanpa dependency doctrine/dbal (tidak dipakai
    // di repo ini) -- raw statement konsisten dengan keterbatasan itu.
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY akses ENUM('admin','user','ver','atasan') NOT NULL DEFAULT 'user'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE users MODIFY akses ENUM('admin','user','ver') NOT NULL DEFAULT 'user'");
    }
};
