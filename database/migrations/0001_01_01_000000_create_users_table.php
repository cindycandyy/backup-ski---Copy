<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skema disesuaikan dengan pegawai2 di sistem lama: login pakai NIK, bukan email.
        // password_migrated: strategi re-hash bertahap dari md5() lama ke Hash::make() (lihat login lama di confirm_login.php).
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 20)->unique();
            $table->string('nama');
            $table->string('jabatan')->nullable()->comment('role generik: MANAGER/KABAG/KASI/KARU/PELAKSANA/DIREKTUR, dari jabatan2.jabat di sistem lama');
            $table->string('departemen')->nullable();
            $table->unsignedInteger('iddep')->nullable();
            $table->enum('akses', ['admin', 'user', 'ver'])->default('user')->comment('role RBAC, dari pegawai2.akses di sistem lama');
            $table->string('password');
            $table->boolean('password_migrated')->default(false)->comment('true setelah re-hash dari md5() lama ke Hash::make()');
            $table->boolean('aktif')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('sessions');
    }
};
