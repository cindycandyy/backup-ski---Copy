<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_punishment_reward', function (Blueprint $table) {
            $table->id();
            $table->string('karyawan_id', 20)->nullable()->comment('nik; NULL = berlaku ke semua karyawan (no hard FK, ikut konvensi sistem lama)');
            $table->year('periode')->comment('tahun periode KPI');
            $table->enum('tipe', ['punishment', 'reward']);
            $table->unsignedTinyInteger('persen')->default(10)->comment('poin persen pencapaian KPI yang dikurangi/ditambah');
            $table->text('alasan')->nullable();
            $table->string('diberikan_oleh', 20)->comment('nik admin yang memberikan');
            $table->timestamps();

            // 1 record aktif per karyawan (atau NULL utk semua) per periode -- pemberian baru
            // menimpa (upsert), bukan menumpuk. MySQL menganggap unique index dgn kolom
            // nullable ('karyawan_id' NULL) sbg berbeda tiap baris, jadi utk periode "semua
            // karyawan" (karyawan_id NULL) keunikannya dijaga di controller (findOrNew manual),
            // bukan cuma index ini.
            $table->unique(['karyawan_id', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_punishment_reward');
    }
};
