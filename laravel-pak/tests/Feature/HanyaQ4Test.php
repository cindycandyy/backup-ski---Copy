<?php

namespace Tests\Feature;

use App\Models\KpiCapaianKuartal;
use App\Services\KpiScoreCalculator;
use Tests\TestCase;

class HanyaQ4Test extends TestCase
{
    public function test_periode_migrasi_hanya_q4_tahun_berikutnya_lengkap(): void
    {
        config(['app.tahun_hanya_q4' => 2026]);
        $calc = app(KpiScoreCalculator::class);

        $this->assertSame(['Q4'], $calc->kuartalWajib('Quarterly', 2026));
        $this->assertSame(['Q1', 'Q2', 'Q3', 'Q4'], $calc->kuartalWajib('Quarterly', 2027));
        $this->assertSame(['Q4'], $calc->kuartalWajib('Yearly', 2027));

        // Q1-Q3 periode migrasi disembunyikan oleh scope, bukan dihapus.
        $this->assertStringContainsString('`kuartal` = ?', KpiCapaianKuartal::query()->toSql());
    }
}
