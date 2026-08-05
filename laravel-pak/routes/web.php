<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BoundaryIndicatorController;
use App\Http\Controllers\HasilPenilaianSkiController;
use App\Http\Controllers\KpiIndividuController;
use App\Http\Controllers\MasterSoalSkiController;
use App\Http\Controllers\MenilaiSkiController;
use App\Http\Controllers\PenilaianSkiController;
use App\Http\Controllers\SkiEvidenceController;
use App\Http\Controllers\StandarSkiController;
use App\Http\Controllers\VerifikasiSkiController;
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

    // Modul Upload Evidence SKI -- Fase 2 Irisan 3, role user (karyawan biasa, bukan admin)
    Route::middleware('role:user,admin')->prefix('ski/upload')->name('ski.upload.')->group(function () {
        Route::get('/', [SkiEvidenceController::class, 'index'])->name('index');
        Route::get('/data', [SkiEvidenceController::class, 'dataSoal'])->name('data');
        Route::get('/soal/{soal}/evidence', [SkiEvidenceController::class, 'evidenceList'])->name('evidence.list');
        Route::post('/evidence', [SkiEvidenceController::class, 'store'])->name('evidence.store');
        Route::delete('/evidence/{evidence}', [SkiEvidenceController::class, 'destroy'])->name('evidence.destroy');
        Route::put('/standar/{standar}/penjelasan', [SkiEvidenceController::class, 'simpanPenjelasan'])->name('penjelasan.store');
    });

    // Modul Proses Penilaian SKI -- Fase 2 Irisan 4a (alur Penilai), role user (karyawan biasa yg jadi penilai)
    Route::middleware('role:user,admin')->prefix('ski/penilaian')->name('ski.penilaian.')->group(function () {
        Route::get('/', [PenilaianSkiController::class, 'index'])->name('index');
        Route::get('/data', [PenilaianSkiController::class, 'dataTugas'])->name('data');
        Route::post('/mulai', [PenilaianSkiController::class, 'mulai'])->name('mulai');
        Route::get('/{penilaian:idpenilaian}', [PenilaianSkiController::class, 'show'])->name('show');
        Route::get('/{penilaian:idpenilaian}/soal', [PenilaianSkiController::class, 'dataSoal'])->name('soal');
        Route::post('/{penilaian:idpenilaian}/jawaban', [PenilaianSkiController::class, 'simpanJawaban'])->name('jawaban.store');
        Route::post('/{penilaian:idpenilaian}/submit', [PenilaianSkiController::class, 'submitFinal'])->name('submit');
    });

    // Modul Verifikasi SKI -- Fase 2 Irisan 4b (alur Approver/SDM), role user (approver adalah pegawai yg ditunjuk, bukan admin sistem)
    Route::middleware('role:user,admin')->prefix('ski/verifikasi')->name('ski.verifikasi.')->group(function () {
        Route::get('/', [VerifikasiSkiController::class, 'index'])->name('index');
        Route::get('/data', [VerifikasiSkiController::class, 'dataKaryawan'])->name('data');
        Route::get('/{penilaian:idpenilaian}/soal', [VerifikasiSkiController::class, 'dataSoal'])->name('soal');
        Route::post('/{penilaian:idpenilaian}/koreksi', [VerifikasiSkiController::class, 'simpanKoreksi'])->name('koreksi.store');
        Route::post('/{penilaian:idpenilaian}/verifikasi', [VerifikasiSkiController::class, 'verifikasi'])->name('verifikasi');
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

        // Irisan 5: rekap hasil penilaian SKI per kuartal; Irisan 6/7: export PDF/Excel asli
        Route::prefix('hasil')->name('hasil.')->group(function () {
            Route::get('/', [HasilPenilaianSkiController::class, 'index'])->name('index');
            Route::get('/rekap', [HasilPenilaianSkiController::class, 'rekap'])->name('rekap');
            Route::get('/detail-kuartal', [HasilPenilaianSkiController::class, 'detailKuartal'])->name('detail-kuartal');
            Route::get('/detail-soal', [HasilPenilaianSkiController::class, 'detailSoal'])->name('detail-soal');
            Route::get('/export/pdf', [HasilPenilaianSkiController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/excel', [HasilPenilaianSkiController::class, 'exportExcel'])->name('export.excel');
        });
    });
});
