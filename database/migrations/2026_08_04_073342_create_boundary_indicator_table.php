<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boundary_indicator', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->enum('reward_punishment', ['Reward', 'Punishment', 'Reward & Punishment']);
            $table->text('keterangan')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->enum('is_aktif', ['y', 'n'])->default('y')->comment('ikut konvensi kolom aktif sistem lama (pegawai2.aktif)');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boundary_indicator');
    }
};
