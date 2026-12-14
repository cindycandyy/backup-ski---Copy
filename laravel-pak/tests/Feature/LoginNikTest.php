<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginNikTest extends TestCase
{
    use RefreshDatabase;

    // NIK boleh diketik huruf kecil / campur / dengan spasi; hasilnya sama.
    public function test_login_nik_tidak_peka_huruf_besar_kecil_dan_spasi(): void
    {
        User::factory()->create(['nik' => 'TP16315', 'aktif' => true]);

        foreach (['TP16315', 'tp16315', 'Tp16315', ' tp16315 '] as $nik) {
            $this->post('/login', ['nik' => $nik, 'password' => 'password'])->assertRedirect();
            $this->assertAuthenticated();
            auth()->logout();
        }
    }
}
