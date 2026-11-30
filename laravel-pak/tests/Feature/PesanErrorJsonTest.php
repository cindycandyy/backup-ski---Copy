<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PesanErrorJsonTest extends TestCase
{
    // Jaring terakhir di bootstrap/app.php tidak boleh menelan error validasi.
    public function test_error_validasi_tetap_422_saat_debug_mati(): void
    {
        config(['app.debug' => false]);
        Route::post('/_tes-validasi', fn () => throw ValidationException::withMessages(['bobot' => 'Melebihi 100%']));

        $this->postJson('/_tes-validasi')
            ->assertStatus(422)
            ->assertJsonPath('errors.bobot.0', 'Melebihi 100%');
    }
}
