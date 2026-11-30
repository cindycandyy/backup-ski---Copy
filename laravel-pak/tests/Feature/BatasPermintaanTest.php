<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatasPermintaanTest extends TestCase
{
    use RefreshDatabase;

    // Membaca daftar tidak boleh menghabiskan jatah tombol simpan/approve.
    public function test_membuka_halaman_berkali_kali_tidak_memblokir_approve(): void
    {
        $this->actingAs(User::factory()->create(['akses' => 'atasan']));

        for ($i = 0; $i < 40; $i++) {
            $this->getJson('/atasan/kpi/pending')->assertOk();
        }

        $this->assertNotSame(429, $this->postJson('/atasan/kpi/999999/approve')->status());
    }
}
