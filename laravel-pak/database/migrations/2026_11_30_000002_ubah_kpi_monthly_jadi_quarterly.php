<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Keputusan atasan: tidak ada lagi KPI Monthly, semuanya Quarterly. Hitungan skornya sama
    // (sama-sama wajib Q1-Q4). Capaian bulanan belum pernah ada saat migration ini dibuat.
    public function up(): void
    {
        DB::table('kpi_individu')->where('frekuensi', 'Monthly')->update(['frekuensi' => 'Quarterly']);
    }

    // Tidak bisa dibalik otomatis: tidak ada cara membedakan KPI yang aslinya Quarterly.
    public function down(): void {}
};
