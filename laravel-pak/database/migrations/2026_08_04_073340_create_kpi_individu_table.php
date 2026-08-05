<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_individu', function (Blueprint $table) {
            $table->id();
            $table->string('karyawan_id', 20)->comment('nik, FK logis ke pegawai.nik (no hard FK, ikut konvensi sistem lama)');
            $table->unsignedInteger('no_urut')->default(0);
            $table->string('nama');
            $table->string('sub')->nullable()->comment('sub-kategori/label tambahan');
            $table->enum('tipe_kpi', ['Teknis Unit Kerja', 'Teknis Individu', 'Kepemimpinan']);
            $table->string('target')->nullable()->comment('deskripsi target, bebas teks');
            $table->decimal('bobot', 5, 2)->default(0)->comment('persen, 0-100');
            $table->enum('polaritas', ['Minimize', 'Maximize'])->default('Maximize');
            $table->enum('tipe_cascade', ['Parent Cascading', 'Direct', 'Cascading'])->default('Direct');
            $table->enum('tipe_target_bulanan', ['Take Last Known', 'Akumulasi', 'Rata-rata'])->default('Take Last Known');
            $table->enum('frekuensi', ['Yearly', 'Monthly', 'Quarterly', 'Semesteran'])->default('Quarterly');
            $table->text('definisi')->nullable();
            $table->text('tujuan_kpi')->nullable();
            $table->enum('tipe_validitas', ['ACTIVITY', 'DOKUMEN', 'SISTEM'])->default('DOKUMEN');
            $table->text('formula_penilaian')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->year('periode')->comment('tahun periode KPI');
            $table->timestamps();

            $table->index(['karyawan_id', 'periode']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_individu');
    }
};
