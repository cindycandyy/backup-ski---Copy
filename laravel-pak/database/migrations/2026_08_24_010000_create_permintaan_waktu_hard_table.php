<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan karyawan utk mengerjakan ujian Hard Comp di luar jam normal (mis. jadwal admin
 * 08:00-16:00, tapi karyawan itu ada keperluan lain di jam tsb). 1 baris = 1 pengajuan utk
 * 1 tanggal tunggal + jendela jam yang diinginkan, admin approve/reject.
 *
 * Approval TIDAK permanen -- berlaku HANYA selama tanggal+jam yang disetujui masih berlangsung
 * (dicek at-request-time via PermintaanWaktuHard::approvedUntukSekarang(), bukan flag yang
 * menggantung selamanya). Lewat dari jendela itu, karyawan otomatis kembali tunduk ke jadwal
 * normal, sesuai keputusan user -- tidak perlu job/cron pembersih terpisah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_waktu_hard', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 20)->comment('nik pegawai yang mengajukan');
            $table->date('tanggal')->comment('tanggal tunggal yang diminta, bukan rentang');
            // string 'H:i' (bukan kolom time) -- konsisten dgn jam_awal/jam_akhir di Setting
            // (SesiUjianHard::jadwal()), supaya perbandingan format jam selalu sebanding tanpa
            // konversi bolak-balik antara kolom time MySQL vs string now()->format('H:i').
            $table->string('jam_mulai', 5);
            $table->string('jam_selesai', 5);
            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->string('catatan_admin')->nullable()->comment('wajib diisi saat reject, opsional saat approve');
            $table->string('diproses_oleh', 20)->nullable()->comment('nik admin yang approve/reject');
            $table->timestamps();

            $table->unique(['nik', 'tanggal'], 'uq_permintaan_waktu_hard_nik_tanggal');
            $table->index(['status', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_waktu_hard');
    }
};
