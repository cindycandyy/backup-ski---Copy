<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Port dari menilai_ski (skema lama). Assignment siapa menilai siapa per periode SKI.
    // Tidak ada FK ke tabel users -- nik disimpan sebagai kolom biasa, konsisten dengan pola
    // Irisan 1 (master data pegawai lengkap belum dimigrasi, ditunda ke Fase 5).
    public function up(): void
    {
        Schema::create('menilai_ski', function (Blueprint $table) {
            $table->id();
            $table->string('nikmenilai', 20)->comment('nik pegawai yang DINILAI');
            $table->string('penilai', 20)->comment('nik penilai ke-1');
            $table->string('approver', 20)->nullable()->comment('nik penilai ke-2 / atasan, opsional');
            $table->year('periode');
            $table->timestamps();

            $table->unique(['nikmenilai', 'periode'], 'uq_menilai_ski_nik_periode');
            $table->index('penilai');
            $table->index('approver');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menilai_ski');
    }
};
