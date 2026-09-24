<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Port dari penilaian2 (skema lama). 1 baris = 1 sesi penilaian oleh 1 penilai
    // terhadap 1 pegawai pada 1 periode. Beda dari penilaian_ski: tidak ada kolom
    // quarter/verifikasi -- Soft Comp/KKJ legacy hanya berperiode tahun, dan tidak
    // ada tahap approval terpisah (agregasi otomatis begitu semua penilai submit).
    public function up(): void
    {
        Schema::create('penilaian_soft_comp', function (Blueprint $table) {
            $table->id('idpenilaian');
            $table->string('nikpenilai', 20)->comment('nik yang login & melakukan penilaian');
            $table->string('nik', 20)->comment('nik pegawai yang dinilai');
            $table->dateTime('tgl')->useCurrent();
            $table->enum('status', ['proses', 'selesai'])->default('proses');
            $table->year('periode');
            $table->enum('tersimpan', ['y', 'n'])->default('n')->comment('y = submit final, tidak bisa diedit lagi lewat alur normal');
            $table->timestamps();

            $table->unique(['nikpenilai', 'nik', 'periode'], 'uq_penilaian_soft_comp_sesi');
            $table->index(['nik', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian_soft_comp');
    }
};
