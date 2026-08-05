<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BoundaryIndicatorController;
use App\Http\Controllers\KpiIndividuController;
use App\Http\Controllers\MasterSoalSkiController;
use App\Http\Controllers\MenilaiSkiController;
use App\Http\Controllers\StandarSkiController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');

    // Modul KPI Individu / SKI Karyawan -- Fase 1 pilot (role user, sama seperti sistem lama)
    Route::middleware('role:user,admin')->prefix('kpi-individu')->name('kpi.')->group(function () {
        Route::get('/', [KpiIndividuController::class, 'index'])->name('index');
        Route::get('/data', [KpiIndividuController::class, 'data'])->name('data');
        Route::get('/{kpi}', [KpiIndividuController::class, 'show'])->name('show');
        Route::post('/', [KpiIndividuController::class, 'store'])->name('store');
        Route::delete('/{kpi}', [KpiIndividuController::class, 'destroy'])->name('destroy');
        Route::post('/capaian', [KpiIndividuController::class, 'uploadCapaian'])->name('capaian.store');
        Route::get('/data/boundary-indicator', [BoundaryIndicatorController::class, 'data'])->name('boundary');
    });

    // Modul SKI Utama -- Fase 2 irisan pertama (Master Soal + Standar + Approval), role admin
    Route::middleware('role:admin')->prefix('ski')->name('ski.')->group(function () {
        Route::prefix('master-soal')->name('master-soal.')->group(function () {
            Route::get('/', [MasterSoalSkiController::class, 'index'])->name('index');
            Route::get('/data', [MasterSoalSkiController::class, 'data'])->name('data');
            Route::get('/{soal}', [MasterSoalSkiController::class, 'show'])->name('show');
            Route::post('/', [MasterSoalSkiController::class, 'store'])->name('store');
            Route::put('/{soal}', [MasterSoalSkiController::class, 'update'])->name('update');
            Route::delete('/{soal}', [MasterSoalSkiController::class, 'destroy'])->name('destroy');
            Route::post('/{soal}/jawaban', [MasterSoalSkiController::class, 'simpanJawabanSkala'])->name('jawaban.store');
            Route::delete('/jawaban/{jawaban}', [MasterSoalSkiController::class, 'hapusJawaban'])->name('jawaban.destroy');
        });

        Route::prefix('standar')->name('standar.')->group(function () {
            Route::get('/', [StandarSkiController::class, 'index'])->name('index');
            Route::get('/data', [StandarSkiController::class, 'data'])->name('data');
            Route::post('/', [StandarSkiController::class, 'store'])->name('store');
            Route::post('/approve', [StandarSkiController::class, 'approve'])->name('approve');
            Route::post('/unapprove', [StandarSkiController::class, 'unapprove'])->name('unapprove');
            Route::delete('/{standar}', [StandarSkiController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('menilai')->name('menilai.')->group(function () {
            Route::get('/', [MenilaiSkiController::class, 'index'])->name('index');
            Route::get('/data', [MenilaiSkiController::class, 'data'])->name('data');
            Route::get('/opsi-penilai', [MenilaiSkiController::class, 'getOpsiPenilai'])->name('opsi-penilai');
            Route::post('/', [MenilaiSkiController::class, 'store'])->name('store');
            Route::put('/{menilai}', [MenilaiSkiController::class, 'update'])->name('update');
            Route::delete('/{menilai}', [MenilaiSkiController::class, 'destroy'])->name('destroy');
        });
    });
});
