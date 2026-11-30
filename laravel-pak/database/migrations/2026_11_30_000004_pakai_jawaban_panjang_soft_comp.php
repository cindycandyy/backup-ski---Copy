<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Indikator perilaku versi panjang dari sistem lama (kolom `ket_jawaban`). `jawaban` tetap
    // kalimat pendek; teks panjang dibuka saat diklik, seperti sistem lama.
    public function up(): void
    {
        Schema::table('jawaban_soft_comp', function (Blueprint $table) {
            $table->text('keterangan')->nullable()->after('jawaban');
        });

        $data = json_decode(file_get_contents(database_path('seeders/data/soft_comp_jawaban_panjang.json')), true);

        foreach ($data as $kompetensi => $opsi) {
            $soalId = DB::table('soal_soft_comp')->where('kompetensi', $kompetensi)->value('id');

            foreach ($soalId ? $opsi : [] as $bobot => $teks) {
                DB::table('jawaban_soft_comp')->where('soal_soft_comp_id', $soalId)->where('bobot', $bobot)->update(['keterangan' => $teks]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('jawaban_soft_comp', function (Blueprint $table) {
            $table->dropColumn('keterangan');
        });
    }
};
