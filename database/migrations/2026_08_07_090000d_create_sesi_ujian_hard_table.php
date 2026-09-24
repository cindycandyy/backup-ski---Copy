<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu sesi pengerjaan ujian: 1 pegawai x 1 tipe soal x 1 periode.
 * Port tabel `penilaian_hard` sistem lama.
 *
 * `waktu_akhir` diisi waktu_mulai + durasi ujian saat sesi dibuat (sistem lama:
 * 15 menit, lihat kerja_hard.php:14). Disimpan sebagai kolom, bukan dihitung
 * ulang tiap request, supaya timer tetap jalan walau pegawai menutup halaman.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_ujian_hard', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 20)->comment('nik pegawai yang mengerjakan');
            $table->foreignId('tipe_hard_comp_id')->constrained('tipe_hard_comp');
            $table->year('periode');
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_akhir')->comment('batas waktu; waktu_mulai + durasi ujian');
            $table->enum('status', ['proses', 'disimpan'])->default('proses')
                ->comment('disimpan = sudah submit final, nilainya ikut dihitung');
            $table->timestamps();

            $table->unique(['nik', 'tipe_hard_comp_id', 'periode'], 'uq_sesi_ujian_hard');
            $table->index(['periode', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_ujian_hard');
    }
};
