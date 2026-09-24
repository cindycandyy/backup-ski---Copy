<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Port dari penilaian_ski (skema lama). 1 baris = 1 sesi penilaian oleh 1 penilai
    // terhadap 1 pegawai pada 1 periode+kuartal. Kolom verifikasi/verifikator/tgl_verifikasi
    // disiapkan untuk Irisan 4b (Verifikasi SDM), belum dipakai logic di irisan ini.
    public function up(): void
    {
        Schema::create('penilaian_ski', function (Blueprint $table) {
            $table->id('idpenilaian');
            $table->string('nikpenilai', 20)->comment('nik yang login & melakukan penilaian');
            $table->string('nik', 20)->comment('nik pegawai yang dinilai');
            $table->dateTime('tgl')->useCurrent();
            $table->enum('status', ['proses', 'selesai'])->default('proses');
            $table->year('periode');
            $table->enum('quarter', ['Q1', 'Q2', 'Q3', 'Q4']);
            $table->enum('tersimpan', ['y', 'n'])->default('n')->comment('y = submit final, tidak bisa diedit lagi lewat alur normal');
            $table->enum('verifikasi', ['y', 'n'])->default('n')->comment('disiapkan utk Irisan 4b (Verifikasi SDM)');
            $table->string('verifikator', 20)->nullable();
            $table->dateTime('tgl_verifikasi')->nullable();
            $table->timestamps();

            $table->unique(['nikpenilai', 'nik', 'periode', 'quarter'], 'uq_penilaian_ski_sesi');
            $table->index(['nik', 'periode', 'quarter']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian_ski');
    }
};
