<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanNilaiPakExportPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_pdf_seluruh_perusahaan_dengan_banyak_karyawan_tidak_kehabisan_memori(): void
    {
        $admin = User::factory()->create(['akses' => 'admin']);
        User::factory()->count(300)->create(['akses' => 'user', 'departemen' => 'Departemen Uji']);

        $res = $this->actingAs($admin)->get(route('laporan.nilai-pak.export.pdf', ['periode' => 2026]));

        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
    }
}
